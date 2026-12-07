<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Catégories de livres (C-01, admin).
 */
class CategorieModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Toutes les catégories, avec le nombre de livres rattachés (corbeille comprise : ils y sont encore liés).
     */
    public function toutes(): array
    {
        return $this->db->query(
            'SELECT c.id, c.nom, COUNT(l.id) AS nb_livres
             FROM categorie c
             LEFT JOIN livre l ON l.categorie_id = c.id
             GROUP BY c.id
             ORDER BY c.nom COLLATE NOCASE'
        )->fetchAll();
    }

    public function trouver(int $id): ?array
    {
        $requete = $this->db->prepare(
            'SELECT c.id, c.nom, (SELECT COUNT(*) FROM livre l WHERE l.categorie_id = c.id) AS nb_livres
             FROM categorie c WHERE c.id = :id'
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    public function creer(string $nom): int
    {
        $requete = $this->db->prepare('INSERT INTO categorie (nom) VALUES (:nom)');
        $requete->execute(['nom' => $nom]);

        return (int) $this->db->lastInsertId();
    }

    public function renommer(int $id, string $nom): void
    {
        $requete = $this->db->prepare('UPDATE categorie SET nom = :nom WHERE id = :id');
        $requete->execute(['nom' => $nom, 'id' => $id]);
    }

    /**
     * Supprime la catégorie seulement si aucun livre n'y est rattaché (vérifié dans la même requête).
     * false si des livres y sont encore : la base refuserait de toute façon (clé étrangère RESTRICT).
     */
    public function supprimerSiVide(int $id): bool
    {
        $requete = $this->db->prepare(
            'DELETE FROM categorie WHERE id = :id AND NOT EXISTS (SELECT 1 FROM livre WHERE categorie_id = :id)'
        );
        $requete->execute(['id' => $id]);

        return $requete->rowCount() === 1;
    }
}
