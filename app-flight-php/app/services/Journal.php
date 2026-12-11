<?php

declare(strict_types=1);

namespace app\services;

use Flight;

/**
 * Journal des actions d'écriture : qui a fait quoi, quand (I-08, règle métier 7).
 *
 *   Journal::log('modifier', 'livre', $id, ['champs' => ['titre', 'annee']]);
 *   $historique = Journal::pour('livre', $id);
 */
class Journal
{
    /** Entités proposées dans le filtre de /admin/journal. */
    public const ENTITES = ['livre', 'categorie', 'utilisateur', 'demande'];

    /**
     * Enregistre une action de l'utilisateur connecté (Auth::id(), null si visiteur).
     *
     * @param string $action  creer / modifier / supprimer / restaurer / emprunter / rendre…
     * @param string $entite  nom de la table concernée : livre, categorie, utilisateur, emprunt…
     * @param ?int   $id      null si l'élément n'existe pas (ex. connexion échouée avec un e-mail inconnu)
     * @param array  $details informations utiles (stockées en JSON) ; jamais de mot de passe ni de jeton
     */
    public static function log(string $action, string $entite, ?int $id, array $details = []): void
    {
        $requete = Flight::db()->prepare(
            'INSERT INTO journal (utilisateur_id, action, entite, entite_id, details, cree_le)
             VALUES (:utilisateur, :action, :entite, :entite_id, :details, :cree)'
        );
        $requete->execute([
            'utilisateur' => Auth::id(),
            'action' => $action,
            'entite' => $entite,
            'entite_id' => $id,
            'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'cree' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Historique d'un élément, du plus récent au plus ancien.
     * Chaque ligne : id, action, cree_le, details (tableau décodé), utilisateur_id, utilisateur (« Prénom Nom » ou null).
     */
    public static function pour(string $entite, int $id, int $limite = 20): array
    {
        $requete = Flight::db()->prepare(
            "SELECT j.id, j.action, j.details, j.cree_le, j.utilisateur_id,
                    CASE WHEN u.id IS NULL THEN NULL ELSE u.prenom || ' ' || u.nom END AS utilisateur
             FROM journal j
             LEFT JOIN utilisateur u ON u.id = j.utilisateur_id
             WHERE j.entite = :entite AND j.entite_id = :id
             ORDER BY j.cree_le DESC, j.id DESC
             LIMIT :limite"
        );
        $requete->bindValue('entite', $entite);
        $requete->bindValue('id', $id, \PDO::PARAM_INT);
        $requete->bindValue('limite', max(1, $limite), \PDO::PARAM_INT);
        $requete->execute();

        $lignes = $requete->fetchAll();
        foreach ($lignes as &$ligne) {
            $ligne['details'] = $ligne['details'] === null ? [] : json_decode($ligne['details'], true);
        }

        return $lignes;
    }

    /**
     * Nombre de lignes du journal pour ces filtres (même WHERE que lister()).
     *
     * @param array $filtres entite, action, q (nom ou e-mail de l'auteur de l'action), du et au (AAAA-MM-JJ)
     */
    public static function compter(array $filtres): int
    {
        [$where, $parametres] = self::conditions($filtres);
        $requete = Flight::db()->prepare(
            "SELECT COUNT(*) FROM journal j LEFT JOIN utilisateur u ON u.id = j.utilisateur_id $where"
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    /**
     * Une page du journal, de la plus récente à la plus ancienne (mêmes colonnes que pour()).
     */
    public static function lister(array $filtres, int $limite, int $offset): array
    {
        [$where, $parametres] = self::conditions($filtres);
        $requete = Flight::db()->prepare(
            "SELECT j.id, j.action, j.entite, j.entite_id, j.details, j.cree_le, j.utilisateur_id,
                    CASE WHEN u.id IS NULL THEN NULL ELSE u.prenom || ' ' || u.nom END AS utilisateur
             FROM journal j
             LEFT JOIN utilisateur u ON u.id = j.utilisateur_id
             $where
             ORDER BY j.id DESC
             LIMIT :limite OFFSET :offset"
        );
        foreach ($parametres as $cle => $valeur) {
            $requete->bindValue($cle, $valeur);
        }
        $requete->bindValue('limite', max(1, $limite), \PDO::PARAM_INT);
        $requete->bindValue('offset', max(0, $offset), \PDO::PARAM_INT);
        $requete->execute();

        $lignes = $requete->fetchAll();
        foreach ($lignes as &$ligne) {
            $ligne['details'] = $ligne['details'] === null ? [] : (json_decode($ligne['details'], true) ?: []);
        }

        return $lignes;
    }

    /** Actions présentes dans le journal (pour le filtre), par ordre alphabétique. */
    public static function actions(): array
    {
        return Flight::db()->query('SELECT DISTINCT action FROM journal ORDER BY action')->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** WHERE commun à compter() et lister(). Les valeurs passent toujours par des paramètres. */
    private static function conditions(array $filtres): array
    {
        $conditions = [];
        $parametres = [];
        if (($filtres['entite'] ?? null) !== null) {
            $conditions[] = 'j.entite = :entite';
            $parametres['entite'] = $filtres['entite'];
        }
        if (($filtres['action'] ?? null) !== null) {
            $conditions[] = 'j.action = :action';
            $parametres['action'] = $filtres['action'];
        }
        if (($filtres['q'] ?? '') !== '') {
            $conditions[] = "(u.prenom || ' ' || u.nom LIKE :q OR u.email LIKE :q)";
            $parametres['q'] = '%' . $filtres['q'] . '%';
        }
        // Période : dates stockées en UTC « AAAA-MM-JJ HH:MM:SS », journée entière incluse
        if (($filtres['du'] ?? null) !== null) {
            $conditions[] = 'j.cree_le >= :du';
            $parametres['du'] = borne_jour_utc($filtres['du']);
        }
        if (($filtres['au'] ?? null) !== null) {
            $conditions[] = 'j.cree_le <= :au';
            $parametres['au'] = borne_jour_utc($filtres['au'], true);
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $parametres];
    }
}
