<?php

declare(strict_types=1);

namespace app\models;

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
                    c.nom AS categorie,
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

    public function lister(): array
    {
        return $this->filtrer([], 'titre', 'asc', -1, 0);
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
