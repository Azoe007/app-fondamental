<?php

declare(strict_types=1);

/*
 * Réinitialisation complète de la base (I-04).
 *
 *   php database/reset.php                    → base neuve : init.sql + migrations/*.sql + seed
 *   php database/reset.php --livres=100000    → les arguments sont transmis à seed.php
 *   php database/reset.php --vide             → base neuve sans données de test
 */

require __DIR__ . DIRECTORY_SEPARATOR . 'base.php';

$config = base_config();
$fichier = $config['database']['file_path'];

$arguments = array_slice($argv, 1);
$sansSeed = in_array('--vide', $arguments, true);
$argumentsSeed = array_values(array_diff($arguments, ['--vide']));

// 1. Supprimer l'ancienne base (et les fichiers temporaires de SQLite)
foreach ([$fichier, $fichier . '-journal', $fichier . '-wal', $fichier . '-shm'] as $f) {
    if (file_exists($f) && !unlink($f)) {
        fwrite(STDERR, "Impossible de supprimer $f (l'application est-elle en train de l'utiliser ?)\n");
        exit(1);
    }
}
echo "Ancienne base supprimée.\n";

// 2. Recréer le schéma (base_ouvrir exécute init.sql), puis les migrations dans l'ordre des noms
// (même mécanisme que php database/migrate.php : chaque migration est notée dans la table `migration`)
$db = base_ouvrir();
foreach (\app\services\Migrations::appliquer($db, __DIR__ . DIRECTORY_SEPARATOR . 'migrations') as $migration) {
    echo "Migration appliquée : $migration\n";
}
$db = null; // ferme la connexion avant le seed

// 3. Données de test (dans un processus séparé, avec les mêmes arguments)
if ($sansSeed) {
    echo "Base vide prête.\n";
    exit(0);
}
$commande = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'seed.php');
foreach ($argumentsSeed as $argument) {
    $commande .= ' ' . escapeshellarg($argument);
}
passthru($commande, $code);
exit($code);
