<?php

declare(strict_types=1);

/*
 * Exporte la base en deux scripts SQL lisibles (livrable « script SQL du schéma et jeu de données ») :
 *   database/schema.sql : le schéma complet (init.sql + toutes les migrations), tables puis index
 *   database/seed.sql   : les données de démonstration (INSERT)
 *
 *   php database/reset.php && php database/export_sql.php
 *
 * Recréer une base à partir de ces deux fichiers : sqlite3 data.sqlite < schema.sql && sqlite3 data.sqlite < seed.sql
 * (la méthode de référence reste php database/reset.php ; ces fichiers sont régénérés après chaque migration).
 */

require __DIR__ . DIRECTORY_SEPARATOR . 'base.php';

$db = base_ouvrir();
$entete = "-- Généré par php database/export_sql.php le " . gmdate('Y-m-d H:i') . " UTC — ne pas modifier à la main.\n";

// --- Schéma : tables dans l'ordre de création (clés étrangères), puis index ------------
$objets = $db->query(
    "SELECT type, name, sql FROM sqlite_master
     WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%'
     ORDER BY CASE type WHEN 'table' THEN 0 ELSE 1 END, rowid"
)->fetchAll();
$schema = $entete . "PRAGMA foreign_keys = ON;\n\n";
foreach ($objets as $objet) {
    $schema .= $objet['sql'] . ";\n\n";
}
file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'schema.sql', $schema);

// --- Données : une instruction INSERT par ligne, tables dans l'ordre de création -------
$tables = array_column(array_filter($objets, fn ($o) => $o['type'] === 'table'), 'name');
$seed = $entete . "PRAGMA foreign_keys = OFF;\nBEGIN TRANSACTION;\n\n";
$total = 0;
foreach ($tables as $table) {
    $lignes = $db->query('SELECT * FROM "' . $table . '"')->fetchAll(PDO::FETCH_ASSOC);
    if ($lignes === []) {
        continue;
    }
    $seed .= "-- $table (" . count($lignes) . ")\n";
    foreach ($lignes as $ligne) {
        $valeurs = array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $db->quote((string) $v)), array_values($ligne));
        $seed .= 'INSERT INTO "' . $table . '" (' . implode(', ', array_map(fn ($c) => '"' . $c . '"', array_keys($ligne))) . ') VALUES (' . implode(', ', $valeurs) . ");\n";
        $total++;
    }
    $seed .= "\n";
}
$seed .= "COMMIT;\nPRAGMA foreign_keys = ON;\n";
file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'seed.sql', $seed);

echo 'schema.sql : ' . count($tables) . " tables\nseed.sql   : $total lignes\n";
