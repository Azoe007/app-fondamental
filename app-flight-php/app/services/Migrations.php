<?php

declare(strict_types=1);

namespace app\services;

use PDO;
use Throwable;

/**
 * Migrations de la base : chaque changement de schéma est un fichier database/migrations/NNN_nom.sql,
 * appliqué une seule fois, dans l'ordre des noms. La table `migration` retient ce qui a déjà été appliqué.
 *
 * Utilisé par database/migrate.php (base existante), database/reset.php (base neuve)
 * et services.php (base créée au premier lancement).
 */
class Migrations
{
    /**
     * Applique les migrations pas encore passées sur cette base. Chacune dans sa transaction :
     * si une migration échoue, elle est annulée entièrement et les suivantes ne sont pas tentées.
     *
     * @return string[] noms des fichiers appliqués maintenant
     */
    public static function appliquer(PDO $db, string $dossier): array
    {
        $db->exec('CREATE TABLE IF NOT EXISTS migration (
            nom          TEXT PRIMARY KEY,
            appliquee_le TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )');
        $dejaFaites = $db->query('SELECT nom FROM migration')->fetchAll(PDO::FETCH_COLUMN);

        $fichiers = glob(rtrim($dossier, '/\\') . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        sort($fichiers);

        $appliquees = [];
        foreach ($fichiers as $fichier) {
            $nom = basename($fichier);
            if (in_array($nom, $dejaFaites, true)) {
                continue;
            }
            $db->beginTransaction();
            try {
                $db->exec(file_get_contents($fichier));
                $db->prepare('INSERT INTO migration (nom, appliquee_le) VALUES (:nom, :le)')
                    ->execute(['nom' => $nom, 'le' => gmdate('Y-m-d H:i:s')]);
                $db->commit();
            } catch (Throwable $e) {
                $db->rollBack();
                throw new \RuntimeException("Migration $nom échouée : " . $e->getMessage(), 0, $e);
            }
            $appliquees[] = $nom;
        }

        return $appliquees;
    }

    /** Fichiers de migration présents mais pas encore appliqués sur cette base. */
    public static function enAttente(PDO $db, string $dossier): array
    {
        $existe = $db->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'migration'")->fetchColumn();
        $dejaFaites = $existe ? $db->query('SELECT nom FROM migration')->fetchAll(PDO::FETCH_COLUMN) : [];
        $fichiers = array_map('basename', glob(rtrim($dossier, '/\\') . DIRECTORY_SEPARATOR . '*.sql') ?: []);
        sort($fichiers);

        return array_values(array_diff($fichiers, $dejaFaites));
    }
}
