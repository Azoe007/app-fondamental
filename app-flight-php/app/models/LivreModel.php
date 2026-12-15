<?php

declare(strict_types=1);

namespace app\models;

use app\services\Validator;
use PDO;

/**
 * Requêtes sur les livres (catalogue, fiche, formulaire, corbeille) — Tahina.
 *
 * Règle d'or : UNE seule fonction construit le WHERE du catalogue (conditions()),
 * utilisée pour compter() ET pour filtrer() : le total affiché correspond toujours à la liste.
 *
 * Filtres acceptés (tous facultatifs) :
 *   q          texte cherché dans le titre, le nom de l'auteur ou l'ISBN
 *   categorie  id de catégorie
 *   auteur     id de l'auteur
 *   dispo      true = seulement les livres avec au moins un exemplaire disponible
 *   epuise     true = seulement les livres dont aucun exemplaire n'est disponible (stock bas)
 *   statut     'publie' / 'brouillon' (pris en compte seulement si le lecteur a le droit de voir les brouillons)
 *   lecteur    ['role' => ?string, 'id' => ?int] : qui regarde. Absent = visiteur (livres publiés seulement).
 */
class LivreModel
{
    /** Colonnes triables (liste blanche) : clé de l'URL => expression SQL. */
    public const TRIS = [
        'titre' => 'l.titre COLLATE NOCASE',
        'auteur' => 'auteur_nom COLLATE NOCASE',
        'annee' => 'l.annee',
        'categorie' => 'c.nom COLLATE NOCASE',
        'ajout' => 'l.cree_le',
    ];

    /** Exemplaires pas sur l'étagère : emprunts non rendus + mis de côté pour une demande envoyée ou prête. */
    private const SQL_INDISPONIBLES = '(' . DemandeModel::SQL_INDISPONIBLES . ')';

    public function __construct(private PDO $db)
    {
    }

    /**
     * WHERE du catalogue et ses paramètres. Seul endroit où ces conditions sont écrites.
     *
     * @return array{0: string, 1: array}
     */
    public function conditions(array $filtres): array
    {
        $where = ['l.supprime_le IS NULL'];
        $params = [];

        // Visibilité (règle métier 4) : publié pour tous ; brouillons pour l'admin, et pour leur auteur
        $role = $filtres['lecteur']['role'] ?? null;
        $idLecteur = $filtres['lecteur']['id'] ?? null;
        if ($role === 'admin') {
            // tout voir
        } elseif ($role === 'auteur' && $idLecteur !== null) {
            $where[] = "(l.statut = 'publie' OR l.auteur_id = :lecteur_id)";
            $params['lecteur_id'] = (int) $idLecteur;
        } else {
            $where[] = "l.statut = 'publie'";
        }

        if (in_array($filtres['statut'] ?? null, ['publie', 'brouillon'], true)) {
            $where[] = 'l.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        $q = trim((string) ($filtres['q'] ?? ''));
        if ($q !== '') {
            $motif = '%' . strtr($q, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
            $isbn = preg_replace('/[\s-]/', '', $q);
            $where[] = "(l.titre LIKE :q ESCAPE '\\'
                        OR (u.prenom || ' ' || u.nom) LIKE :q ESCAPE '\\'
                        OR (u.nom || ' ' || u.prenom) LIKE :q ESCAPE '\\'
                        OR l.isbn LIKE :isbn ESCAPE '\\')";
            $params['q'] = $motif;
            $params['isbn'] = '%' . strtr((string) $isbn, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
        }

        if (!empty($filtres['categorie'])) {
            $where[] = 'l.categorie_id = :categorie';
            $params['categorie'] = (int) $filtres['categorie'];
        }

        if (!empty($filtres['auteur'])) {
            $where[] = 'l.auteur_id = :auteur';
            $params['auteur'] = (int) $filtres['auteur'];
        }

        if (!empty($filtres['dispo'])) {
            $where[] = 'l.nb_exemplaires > ' . self::SQL_INDISPONIBLES;
        }
        if (!empty($filtres['epuise'])) {
            $where[] = 'l.nb_exemplaires <= ' . self::SQL_INDISPONIBLES;
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * Nombre de livres correspondant aux filtres (même WHERE que filtrer()).
     */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->conditions($filtres);
        $requete = $this->db->prepare(
            "SELECT COUNT(*)
             FROM livre l
             JOIN utilisateur u ON u.id = l.auteur_id
             WHERE $where"
        );
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    /**
     * Une page du catalogue, en une seule requête (catégorie, auteur et disponibilité par JOIN / sous-requête).
     *
     * @param string $tri   clé de self::TRIS (sinon tri par titre)
     * @param string $ordre 'asc' ou 'desc'
     */
    public function filtrer(array $filtres, string $tri, string $ordre, int $limite, int $offset): array
    {
        [$where, $params] = $this->conditions($filtres);
        $colonne = self::TRIS[$tri] ?? self::TRIS['titre'];
        $sens = $ordre === 'desc' ? 'DESC' : 'ASC';

        $requete = $this->db->prepare(
            "SELECT l.id, l.titre, l.isbn, l.annee, l.nb_exemplaires, l.statut, l.auteur_id, l.categorie_id,
                    l.cree_le, c.nom AS categorie,
                    u.prenom || ' ' || u.nom AS auteur_nom,
                    l.nb_exemplaires - " . self::SQL_INDISPONIBLES . " AS disponibles
             FROM livre l
             JOIN categorie c ON c.id = l.categorie_id
             JOIN utilisateur u ON u.id = l.auteur_id
             WHERE $where
             ORDER BY $colonne $sens, l.id $sens
             LIMIT :limite OFFSET :offset"
        );
        foreach ($params as $nom => $valeur) {
            $requete->bindValue($nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $requete->bindValue('limite', $limite, PDO::PARAM_INT);
        $requete->bindValue('offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    /**
     * Un livre avec sa catégorie, son auteur et sa disponibilité, même supprimé (null si l'id n'existe pas).
     * Contient 'statut', 'supprime_le' et 'disponibles' : directement utilisable par Policy.
     */
    public function trouver(int $id): ?array
    {
        $requete = $this->db->prepare(
            "SELECT l.*, c.nom AS categorie,
                    u.prenom || ' ' || u.nom AS auteur_nom,
                    " . self::SQL_INDISPONIBLES . " AS en_cours,
                    l.nb_exemplaires - " . self::SQL_INDISPONIBLES . " AS disponibles
             FROM livre l
             JOIN categorie c ON c.id = l.categorie_id
             JOIN utilisateur u ON u.id = l.auteur_id
             WHERE l.id = :id"
        );
        $requete->execute(['id' => $id]);
        $livre = $requete->fetch();

        return $livre === false ? null : $livre;
    }

    /**
     * Livres publiés par titre, pour l'API. Sans paramètre : tous (comportement de la v1, inchangé).
     * Le nombre total correspondant s'obtient avec compter(['statut' => $statut]) : même WHERE.
     *
     * @param ?string $statut   'publie' / 'brouillon', null = pas de filtre
     * @param ?int    $limite   nombre de livres, null = tous
     * @param int     $decalage nombre de livres à sauter (pagination)
     */
    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        return $this->filtrer(['statut' => $statut], 'titre', 'asc', $limite ?? -1, $decalage);
    }

    /**
     * Derniers livres publiés (accueil).
     */
    public function derniers(int $nombre): array
    {
        return $this->filtrer([], 'ajout', 'desc', $nombre, 0);
    }

    /**
     * Catégories pour les listes déroulantes (filtre du catalogue, formulaire).
     */
    public function categories(): array
    {
        return $this->db->query('SELECT id, nom FROM categorie ORDER BY nom COLLATE NOCASE')->fetchAll();
    }

    /**
     * Comptes qui peuvent être auteurs d'un livre (choix de l'admin dans le formulaire).
     */
    public function auteursPossibles(): array
    {
        return $this->db->query(
            "SELECT id, prenom || ' ' || nom AS nom
             FROM utilisateur
             WHERE role IN ('auteur', 'admin') AND supprime_le IS NULL
             ORDER BY nom COLLATE NOCASE, prenom COLLATE NOCASE"
        )->fetchAll();
    }

    public function estAuteurPossible(int $id): bool
    {
        $requete = $this->db->prepare(
            "SELECT COUNT(*) FROM utilisateur WHERE id = :id AND role IN ('auteur', 'admin') AND supprime_le IS NULL"
        );
        $requete->execute(['id' => $id]);

        return (int) $requete->fetchColumn() > 0;
    }

    /** Champs modifiables d'un livre (le reste est géré par le code). */
    public const CHAMPS = ['titre', 'isbn', 'resume', 'annee', 'nb_exemplaires', 'categorie_id', 'auteur_id', 'statut'];

    // -------------------------------------------------------------------------
    // Validation partagée : le formulaire du site ET l'API appellent ces méthodes.
    // Une règle modifiée ici s'applique partout.
    // -------------------------------------------------------------------------

    /**
     * Garde seulement les champs autorisés et les met au même format, d'où qu'ils viennent
     * (formulaire : textes ; JSON : nombres possibles) : textes sans espaces autour, ISBN sans tirets.
     *
     * @param string[] $champs champs acceptés (un auteur ne peut pas choisir auteur_id sur le site)
     */
    public static function normaliser(array $brut, array $champs = self::CHAMPS): array
    {
        $saisie = [];
        foreach ($champs as $champ) {
            if (!array_key_exists($champ, $brut)) {
                continue;
            }
            $valeur = $brut[$champ];
            $saisie[$champ] = is_scalar($valeur) && !is_bool($valeur) ? trim((string) $valeur) : '';
        }
        // ISBN stocké sans tirets ni espaces (voir init.sql)
        if (isset($saisie['isbn'])) {
            $saisie['isbn'] = strtoupper(str_replace(['-', ' '], '', $saisie['isbn']));
        }

        return $saisie;
    }

    /**
     * Règles d'un livre. Renvoie [champ => message] ; tableau vide = valide.
     *
     * @param ?array $livre        le livre modifié (null pour une création) : ISBN unique hors lui-même,
     *                             et pas moins d'exemplaires que ceux empruntés ou réservés
     * @param bool   $avecAuteur   l'auteur est-il choisi dans la saisie (admin sur le site, toujours dans l'API)
     */
    public function valider(array $saisie, ?array $livre = null, bool $avecAuteur = true): array
    {
        $unique = 'unique:livre,isbn' . ($livre === null ? '' : ',' . $livre['id']);
        $regles = [
            'titre' => 'requis|max:200',
            'isbn' => 'isbn|' . $unique,
            'resume' => 'max:5000',
            'annee' => 'entier|entre:0,' . (int) gmdate('Y'),
            'nb_exemplaires' => 'requis|entier|entre:1,999',
            'categorie_id' => 'requis|entier|existe:categorie,id',
            'statut' => 'requis|in:brouillon,publie',
        ];
        if ($avecAuteur) {
            $regles['auteur_id'] = 'requis|entier';
        }
        $erreurs = Validator::valider($saisie, $regles, [
            'titre' => t('livres.champ.titre'),
            'isbn' => t('livres.champ.isbn'),
            'resume' => t('livres.champ.resume'),
            'annee' => t('livres.champ.annee'),
            'nb_exemplaires' => t('livres.champ.nb_exemplaires'),
            'categorie_id' => t('livres.champ.categorie'),
            'statut' => t('livres.champ.statut'),
            'auteur_id' => t('livres.champ.auteur'),
        ]);

        if ($avecAuteur && !isset($erreurs['auteur_id']) && !$this->estAuteurPossible((int) $saisie['auteur_id'])) {
            $erreurs['auteur_id'] = t('livres.erreur.auteur_invalide');
        }
        // On ne peut pas descendre sous le nombre d'exemplaires actuellement empruntés ou réservés
        if ($livre !== null && !isset($erreurs['nb_exemplaires']) && (int) $saisie['nb_exemplaires'] < (int) $livre['en_cours']) {
            $erreurs['nb_exemplaires'] = t('livres.erreur.exemplaires_empruntes', ['n' => $livre['en_cours']]);
        }

        return $erreurs;
    }

    /**
     * Saisie validée → valeurs des colonnes (types de la base, champs vides → NULL).
     * auteur_id doit être présent dans $saisie (choisi, ou imposé par l'appelant).
     */
    public static function preparer(array $saisie): array
    {
        return [
            'titre' => $saisie['titre'],
            'isbn' => ($saisie['isbn'] ?? '') === '' ? null : $saisie['isbn'],
            'resume' => ($saisie['resume'] ?? '') === '' ? null : $saisie['resume'],
            'annee' => ($saisie['annee'] ?? '') === '' ? null : (int) $saisie['annee'],
            'nb_exemplaires' => (int) $saisie['nb_exemplaires'],
            'categorie_id' => (int) $saisie['categorie_id'],
            'auteur_id' => (int) $saisie['auteur_id'],
            'statut' => $saisie['statut'],
        ];
    }

    /**
     * @param array $donnees valeurs de self::CHAMPS, déjà validées
     * @return int id du nouveau livre
     */
    public function creer(array $donnees): int
    {
        $maintenant = gmdate('Y-m-d H:i:s');
        $requete = $this->db->prepare(
            'INSERT INTO livre (titre, isbn, resume, annee, nb_exemplaires, categorie_id, auteur_id, statut, cree_le, maj_le)
             VALUES (:titre, :isbn, :resume, :annee, :nb_exemplaires, :categorie_id, :auteur_id, :statut, :cree, :cree)'
        );
        $requete->execute($this->valeurs($donnees) + ['cree' => $maintenant]);

        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, array $donnees): void
    {
        $requete = $this->db->prepare(
            'UPDATE livre SET titre = :titre, isbn = :isbn, resume = :resume, annee = :annee,
                    nb_exemplaires = :nb_exemplaires, categorie_id = :categorie_id, auteur_id = :auteur_id,
                    statut = :statut, maj_le = :maj
             WHERE id = :id'
        );
        $requete->execute($this->valeurs($donnees) + ['maj' => gmdate('Y-m-d H:i:s'), 'id' => $id]);
    }

    /** Suppression logique : le livre passe dans la corbeille. */
    public function mettreALaCorbeille(int $id): void
    {
        $requete = $this->db->prepare('UPDATE livre SET supprime_le = :maintenant WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(['maintenant' => gmdate('Y-m-d H:i:s'), 'id' => $id]);
    }

    /** Sortie de la corbeille : le livre revient à l'identique. */
    public function restaurer(int $id): void
    {
        $requete = $this->db->prepare('UPDATE livre SET supprime_le = NULL WHERE id = :id');
        $requete->execute(['id' => $id]);
    }

    // --- Corbeille (S-02) ------------------------------------------------------

    public function compterCorbeille(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM livre WHERE supprime_le IS NOT NULL')->fetchColumn();
    }

    /**
     * Livres supprimés, les plus récents d'abord, avec qui les a supprimés (dernière ligne « supprimer » du journal).
     */
    public function corbeille(int $limite, int $offset): array
    {
        $requete = $this->db->prepare(
            "SELECT l.id, l.titre, l.isbn, l.supprime_le, c.nom AS categorie,
                    u.prenom || ' ' || u.nom AS auteur_nom,
                    (SELECT su.prenom || ' ' || su.nom
                     FROM journal j JOIN utilisateur su ON su.id = j.utilisateur_id
                     WHERE j.entite = 'livre' AND j.entite_id = l.id AND j.action = 'supprimer'
                     ORDER BY j.cree_le DESC, j.id DESC LIMIT 1) AS supprime_par,
                    (SELECT COUNT(*) FROM emprunt e WHERE e.livre_id = l.id) AS nb_emprunts
             FROM livre l
             JOIN categorie c ON c.id = l.categorie_id
             JOIN utilisateur u ON u.id = l.auteur_id
             WHERE l.supprime_le IS NOT NULL
             ORDER BY l.supprime_le DESC, l.id DESC
             LIMIT :limite OFFSET :offset"
        );
        $requete->bindValue('limite', $limite, PDO::PARAM_INT);
        $requete->bindValue('offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    /**
     * Demandes envoyées, prêtes, retirées ou annulées qui contiennent ce livre : comme l'historique d'emprunts,
     * elles interdisent la suppression définitive (on garde la fiche de chaque demande complète).
     */
    public function nombreDemandes(int $id): int
    {
        $requete = $this->db->prepare(
            "SELECT COUNT(*) FROM demande_ligne dl JOIN demande d ON d.id = dl.demande_id
             WHERE dl.livre_id = :id AND d.statut != 'panier'"
        );
        $requete->execute(['id' => $id]);

        return (int) $requete->fetchColumn();
    }

    /** Nombre total d'emprunts (rendus ou non) d'un livre : un historique interdit la suppression définitive. */
    public function nombreEmprunts(int $id): int
    {
        $requete = $this->db->prepare('SELECT COUNT(*) FROM emprunt WHERE livre_id = :id');
        $requete->execute(['id' => $id]);

        return (int) $requete->fetchColumn();
    }

    /**
     * Suppression définitive d'un livre de la corbeille. Le journal est conservé.
     * L'appelant vérifie avant qu'il n'y a aucun emprunt (la clé étrangère RESTRICT le garantit aussi).
     */
    public function supprimerDefinitivement(int $id): void
    {
        // Le livre peut encore traîner dans des paniers (sélections non envoyées) : on l'en retire
        $this->db->prepare(
            "DELETE FROM demande_ligne WHERE livre_id = :id
               AND demande_id IN (SELECT id FROM demande WHERE statut = 'panier')"
        )->execute(['id' => $id]);
        $requete = $this->db->prepare('DELETE FROM livre WHERE id = :id AND supprime_le IS NOT NULL');
        $requete->execute(['id' => $id]);
    }

    private function valeurs(array $donnees): array
    {
        $valeurs = [];
        foreach (self::CHAMPS as $champ) {
            $valeurs[$champ] = $donnees[$champ] ?? null;
        }

        return $valeurs;
    }
}
