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
    /**
     * Enregistre une action de l'utilisateur connecté (Auth::id(), null si visiteur).
     *
     * @param string $action  creer / modifier / supprimer / restaurer / emprunter / rendre…
     * @param string $entite  nom de la table concernée : livre, categorie, utilisateur, emprunt…
     * @param array  $details informations utiles (stockées en JSON) ; jamais de mot de passe ni de jeton
     */
    public static function log(string $action, string $entite, int $id, array $details = []): void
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
}
