<?php

declare(strict_types=1);

/*
 * Applique les migrations en attente sur la base EXISTANTE, sans perdre les données.
 *
 *   php database/migrate.php            → applique ce qui manque
 *   php database/migrate.php --statut   → affiche seulement ce qui est appliqué / en attente
 *
 * Pour repartir d'une base neuve (schéma + migrations + données de test) : php database/reset.php
 */

use app\services\Migrations;

require __DIR__ . DIRECTORY_SEPARATOR . 'base.php';

$db = base_ouvrir();
$dossier = __DIR__ . DIRECTORY_SEPARATOR . 'migrations';

if (in_array('--statut', array_slice($argv, 1), true)) {
    $attente = Migrations::enAttente($db, $dossier);
    echo $attente === [] ? "Base à jour : aucune migration en attente.\n" : "En attente :\n  " . implode("\n  ", $attente) . "\n";
    exit(0);
}

try {
    $appliquees = Migrations::appliquer($db, $dossier);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

if ($appliquees === []) {
    echo "Base à jour : aucune migration en attente.\n";
}
foreach ($appliquees as $nom) {
    echo "Migration appliquée : $nom\n";
}
