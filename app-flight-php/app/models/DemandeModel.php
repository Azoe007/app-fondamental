<?php

declare(strict_types=1);

namespace app\models;

use app\services\Paginator;
use PDO;

/**
 * Demandes d'emprunt (« commandes ») et leurs lignes — Ayman.
 *
 * Parcours, inspiré du « prêt à emporter » des bibliothèques :
 *   panier (la sélection du lecteur) → envoyee (transmise à la bibliothèque, exemplaires mis de côté)
 *   → prete (livres posés à l'accueil) → retiree (livres remis : un emprunt par ligne)
 *   envoyee / prete → annulee (par le lecteur ou par la bibliothèque)
 *
 * Chaque changement de statut est écrit dans demande_historique (qui, quand, de quoi vers quoi).
 */
class DemandeModel
{
    public const STATUTS = ['panier', 'envoyee', 'prete', 'retiree', 'annulee'];

    /** Transitions autorisées : statut actuel → statuts suivants possibles. Contrôlées ici ET dans Policy. */
    public const TRANSITIONS = [
        'panier' => ['envoyee'],
        'envoyee' => ['prete', 'annulee'],
        'prete' => ['retiree', 'annulee'],
        'retiree' => [],
        'annulee' => [],
    ];

    /** Statuts où les exemplaires sont mis de côté pour le lecteur (ils ne sont plus disponibles). */
    public const STATUTS_RESERVANT = ['envoyee', 'prete'];

    public function __construct(private PDO $db)
    {
    }

    // ---------------------------------------------------------------------------
    // Panier
    // ---------------------------------------------------------------------------

    /** Le panier ouvert du lecteur, ou null. */
    public function panierDe(int $utilisateurId): ?array
    {
        $requete = $this->db->prepare("SELECT * FROM demande WHERE utilisateur_id = :u AND statut = 'panier'");
        $requete->execute(['u' => $utilisateurId]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** Id du panier du lecteur, créé s'il n'existe pas encore. */
    public function ouvrirPanier(int $utilisateurId): int
    {
        $panier = $this->panierDe($utilisateurId);
        if ($panier !== null) {
            return (int) $panier['id'];
        }
        $maintenant = self::maintenant();
        $this->db->prepare(
            "INSERT INTO demande (utilisateur_id, statut, cree_le, maj_le) VALUES (:u, 'panier', :m, :m)"
        )->execute(['u' => $utilisateurId, 'm' => $maintenant]);
        $id = (int) $this->db->lastInsertId();
        $this->ajouterHistorique($id, null, 'panier', $utilisateurId, null, $maintenant);

        return $id;
    }

    /** Ajoute un livre ; false s'il y était déjà (double clic, deux onglets). */
    public function ajouterLigne(int $demandeId, int $livreId): bool
    {
        $requete = $this->db->prepare(
            'INSERT OR IGNORE INTO demande_ligne (demande_id, livre_id, ajoute_le) VALUES (:d, :l, :m)'
        );
        $requete->execute(['d' => $demandeId, 'l' => $livreId, 'm' => self::maintenant()]);

        return $requete->rowCount() === 1;
    }

    /** Retire une ligne, seulement si elle appartient à ce panier. */
    public function retirerLigne(int $demandeId, int $ligneId): bool
    {
        $requete = $this->db->prepare('DELETE FROM demande_ligne WHERE id = :id AND demande_id = :d');
        $requete->execute(['id' => $ligneId, 'd' => $demandeId]);

        return $requete->rowCount() === 1;
    }

    /** Le livre est-il déjà dans le panier de ce lecteur ? */
    public function estDansPanier(int $utilisateurId, int $livreId): bool
    {
        $requete = $this->db->prepare(
            "SELECT COUNT(*) FROM demande_ligne dl JOIN demande d ON d.id = dl.demande_id
             WHERE d.utilisateur_id = :u AND d.statut = 'panier' AND dl.livre_id = :l"
        );
        $requete->execute(['u' => $utilisateurId, 'l' => $livreId]);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * Nombre de livres de ce lecteur dans des demandes aux statuts donnés
     * (ex. ['panier'] pour le compteur du menu, STATUTS_RESERVANT pour la limite d'emprunts).
     * Un livre mis à la corbeille entre-temps ne compte plus.
     */
    public function compterLivres(int $utilisateurId, array $statuts): int
    {
        $marques = implode(', ', array_fill(0, count($statuts), '?'));
        $requete = $this->db->prepare(
            "SELECT COUNT(*) FROM demande_ligne dl
             JOIN demande d ON d.id = dl.demande_id
             JOIN livre l ON l.id = dl.livre_id
             WHERE d.utilisateur_id = ? AND d.statut IN ($marques) AND l.supprime_le IS NULL"
        );
        $requete->execute([$utilisateurId, ...$statuts]);

        return (int) $requete->fetchColumn();
    }

    /** Ce livre est-il déjà demandé par ce lecteur dans une demande envoyée ou prête ? */
    public function estReservePar(int $utilisateurId, int $livreId): bool
    {
        $requete = $this->db->prepare(
            "SELECT COUNT(*) FROM demande_ligne dl JOIN demande d ON d.id = dl.demande_id
             WHERE d.utilisateur_id = :u AND d.statut IN ('envoyee', 'prete') AND dl.livre_id = :l"
        );
        $requete->execute(['u' => $utilisateurId, 'l' => $livreId]);

        return (int) $requete->fetchColumn() > 0;
    }

    // ---------------------------------------------------------------------------
    // Fiche d'une demande
    // ---------------------------------------------------------------------------

    /** Une demande avec son lecteur et son nombre de livres, ou null. */
    public function trouver(int $id): ?array
    {
        $requete = $this->db->prepare(
            "SELECT d.*, u.prenom || ' ' || u.nom AS lecteur, u.email AS lecteur_email,
                    (SELECT COUNT(*) FROM demande_ligne dl WHERE dl.demande_id = d.id) AS nb_livres
             FROM demande d
             JOIN utilisateur u ON u.id = d.utilisateur_id
             WHERE d.id = :id"
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Les lignes d'une demande, en UNE requête (livre, catégorie, auteur, disponibilité, emprunt lié) :
     * pas de requête par ligne (problème N+1).
     */
    public function lignes(int $demandeId): array
    {
        $requete = $this->db->prepare(
            "SELECT dl.id, dl.livre_id, dl.emprunt_id, dl.ajoute_le,
                    l.titre, l.statut AS livre_statut, l.supprime_le AS livre_supprime_le, l.nb_exemplaires,
                    c.nom AS categorie, a.prenom || ' ' || a.nom AS auteur_nom, l.auteur_id,
                    l.nb_exemplaires - (" . self::SQL_INDISPONIBLES . ") AS disponibles,
                    e.emprunte_le, e.retour_prevu_le, e.rendu_le,
                    CASE
                        WHEN e.id IS NULL THEN NULL
                        WHEN e.rendu_le IS NOT NULL THEN 'rendu'
                        WHEN e.retour_prevu_le < :maintenant THEN 'en_retard'
                        ELSE 'en_cours'
                    END AS emprunt_statut
             FROM demande_ligne dl
             JOIN livre l ON l.id = dl.livre_id
             JOIN categorie c ON c.id = l.categorie_id
             JOIN utilisateur a ON a.id = l.auteur_id
             LEFT JOIN emprunt e ON e.id = dl.emprunt_id
             WHERE dl.demande_id = :d
             ORDER BY dl.id"
        );
        $requete->execute(['d' => $demandeId, 'maintenant' => self::maintenant()]);

        return $requete->fetchAll();
    }

    /** Historique des statuts, du plus ancien au plus récent (lecture chronologique sur la fiche). */
    public function historique(int $demandeId): array
    {
        $requete = $this->db->prepare(
            "SELECT h.ancien_statut, h.nouveau_statut, h.motif, h.cree_le, h.utilisateur_id,
                    CASE WHEN u.id IS NULL THEN NULL ELSE u.prenom || ' ' || u.nom END AS utilisateur,
                    u.role AS utilisateur_role
             FROM demande_historique h
             LEFT JOIN utilisateur u ON u.id = h.utilisateur_id
             WHERE h.demande_id = :d
             ORDER BY h.cree_le, h.id"
        );
        $requete->execute(['d' => $demandeId]);

        return $requete->fetchAll();
    }

    /**
     * Change le statut si (et seulement si) la demande est encore dans le statut attendu
     * et que la transition est autorisée. Écrit la ligne d'historique.
     * false si quelqu'un l'a changée entre-temps (double clic, deux personnes en même temps).
     */
    public function changerStatut(int $id, string $de, string $vers, ?int $utilisateurId, ?string $motif = null): bool
    {
        if (!in_array($vers, self::TRANSITIONS[$de] ?? [], true)) {
            return false;
        }
        $maintenant = self::maintenant();
        $requete = $this->db->prepare(
            'UPDATE demande
             SET statut = :vers, maj_le = :m, envoyee_le = CASE WHEN :vers = \'envoyee\' THEN :m ELSE envoyee_le END
             WHERE id = :id AND statut = :de'
        );
        $requete->execute(['vers' => $vers, 'm' => $maintenant, 'id' => $id, 'de' => $de]);
        if ($requete->rowCount() !== 1) {
            return false;
        }
        $this->ajouterHistorique($id, $de, $vers, $utilisateurId, $motif, $maintenant);

        return true;
    }

    /** L'admin ouvre (ou fait avancer) la demande pour la première fois : elle n'est plus « nouvelle ». */
    public function marquerVue(int $id): void
    {
        $this->db->prepare('UPDATE demande SET vue_le = :m WHERE id = :id AND vue_le IS NULL')
            ->execute(['m' => self::maintenant(), 'id' => $id]);
    }

    /**
     * Statut tel qu'on le montre : la bibliothèque distingue une demande envoyée « nouvelle » (pas encore vue)
     * d'une demande « à préparer » ; le lecteur voit le statut de son point de vue (clés demandes.statut_lecteur.*).
     */
    public static function etatAdmin(array $demande): string
    {
        return match ($demande['statut']) {
            'envoyee' => $demande['vue_le'] === null ? 'nouvelle' : 'a_preparer',
            'prete' => 'comptoir',
            default => $demande['statut'],
        };
    }

        /** Relie une ligne à l'emprunt créé au moment du retrait. */
    public function lierEmprunt(int $ligneId, int $empruntId): void
    {
        $this->db->prepare('UPDATE demande_ligne SET emprunt_id = :e WHERE id = :id')
            ->execute(['e' => $empruntId, 'id' => $ligneId]);
    }

    // ---------------------------------------------------------------------------
    // Listes (mes demandes, toutes les demandes pour la bibliothèque)
    // ---------------------------------------------------------------------------

    /**
     * Files de travail de la bibliothèque (onglets de /admin/demandes) :
     *   nouvelles  : envoyées et pas encore ouvertes par l'admin
     *   a_preparer : envoyées, déjà vues, livres pas encore posés au comptoir
     *   comptoir   : livres posés au comptoir, à remettre au lecteur quand il passe
     *   a_traiter  : les trois ci-dessus ; terminees : retirées ou annulées ; toutes
     */
    public const FILES = ['a_traiter', 'nouvelles', 'a_preparer', 'comptoir', 'terminees', 'toutes'];

    /** Tris proposés dans la liste admin (colonne SQL fixe : jamais la valeur de l'URL). */
    public const TRIS = [
        // Le plus urgent d'abord : nouvelles, puis à préparer, puis au comptoir
        'priorite' => "CASE WHEN d.statut = 'envoyee' AND d.vue_le IS NULL THEN 0 WHEN d.statut = 'envoyee' THEN 1 WHEN d.statut = 'prete' THEN 2 ELSE 3 END",
        'envoi' => 'd.envoyee_le',
        'maj' => 'd.maj_le',
        'lecteur' => 'u.nom',
        'livres' => 'nb_livres',
    ];

    /**
     * @param array $filtres utilisateur_id, statut, q (lecteur, e-mail ou n° de demande), du, au (date d'envoi)
     */
    public function compter(array $filtres): int
    {
        [$where, $parametres] = $this->conditions($filtres);
        $requete = $this->db->prepare("SELECT COUNT(*) FROM demande d JOIN utilisateur u ON u.id = d.utilisateur_id WHERE $where");
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    public function filtrer(array $filtres, Paginator $paginator, string $tri = 'envoi', string $ordre = 'desc'): array
    {
        [$where, $parametres] = $this->conditions($filtres);
        $colonne = self::TRIS[$tri] ?? self::TRIS['envoi'];
        $sens = $ordre === 'asc' ? 'ASC' : 'DESC';
        $requete = $this->db->prepare(
            "SELECT d.id, d.utilisateur_id, d.statut, d.envoyee_le, d.maj_le, d.vue_le,
                    u.prenom || ' ' || u.nom AS lecteur,
                    (SELECT COUNT(*) FROM demande_ligne dl WHERE dl.demande_id = d.id) AS nb_livres
             FROM demande d
             JOIN utilisateur u ON u.id = d.utilisateur_id
             WHERE $where
             ORDER BY $colonne $sens, d.id $sens
             LIMIT :limite OFFSET :offset"
        );
        foreach ($parametres as $cle => $valeur) {
            $requete->bindValue($cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $requete->bindValue('limite', $paginator->parPage, PDO::PARAM_INT);
        $requete->bindValue('offset', $paginator->offset, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    /** WHERE commun à compter() et filtrer(). Les paniers ne sont jamais listés : ils restent privés. */
    private function conditions(array $filtres): array
    {
        $conditions = ["d.statut != 'panier'"];
        $parametres = [];
        if (isset($filtres['utilisateur_id'])) {
            $conditions[] = 'd.utilisateur_id = :utilisateur_id';
            $parametres['utilisateur_id'] = (int) $filtres['utilisateur_id'];
        }
        if (isset($filtres['statut'])) {
            $conditions[] = 'd.statut = :statut';
            $parametres['statut'] = $filtres['statut'];
        }
        if (isset($filtres['file'])) {
            $conditions[] = match ($filtres['file']) {
                'nouvelles' => "d.statut = 'envoyee' AND d.vue_le IS NULL",
                'a_preparer' => "d.statut = 'envoyee' AND d.vue_le IS NOT NULL",
                'comptoir' => "d.statut = 'prete'",
                'a_traiter' => "d.statut IN ('envoyee', 'prete')",
                'terminees' => "d.statut IN ('retiree', 'annulee')",
                default => '1 = 1',
            };
        }
        if (($filtres['q'] ?? '') !== '') {
            $q = ltrim($filtres['q'], '#');
            if (ctype_digit($q)) {
                $conditions[] = 'd.id = :numero';
                $parametres['numero'] = (int) $q;
            } else {
                $conditions[] = "(u.prenom || ' ' || u.nom LIKE :q OR u.email LIKE :q)";
                $parametres['q'] = '%' . $filtres['q'] . '%';
            }
        }
        if (!empty($filtres['du'])) {
            $conditions[] = 'd.envoyee_le >= :du';
            $parametres['du'] = borne_jour_utc($filtres['du']);
        }
        if (!empty($filtres['au'])) {
            $conditions[] = 'd.envoyee_le <= :au';
            $parametres['au'] = borne_jour_utc($filtres['au'], true);
        }

        return [implode(' AND ', $conditions), $parametres];
    }

    /**
     * Exemplaires d'un livre qui ne sont pas sur l'étagère : emprunts non rendus + mis de côté pour une demande.
     * S'utilise dans une requête où le livre s'appelle « l ». Repris par LivreModel pour la disponibilité.
     */
    public const SQL_INDISPONIBLES =
        '(SELECT COUNT(*) FROM emprunt ex WHERE ex.livre_id = l.id AND ex.rendu_le IS NULL)
         + (SELECT COUNT(*) FROM demande_ligne rl JOIN demande rd ON rd.id = rl.demande_id
            WHERE rl.livre_id = l.id AND rd.statut IN (\'envoyee\', \'prete\'))';

    private function ajouterHistorique(int $demandeId, ?string $de, string $vers, ?int $utilisateurId, ?string $motif, string $quand): void
    {
        $this->db->prepare(
            'INSERT INTO demande_historique (demande_id, ancien_statut, nouveau_statut, utilisateur_id, motif, cree_le)
             VALUES (:d, :de, :vers, :u, :motif, :quand)'
        )->execute(['d' => $demandeId, 'de' => $de, 'vers' => $vers, 'u' => $utilisateurId, 'motif' => $motif, 'quand' => $quand]);
    }

    private static function maintenant(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
