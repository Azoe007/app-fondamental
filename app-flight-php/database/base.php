<?php

declare(strict_types=1);

/*
 * Outils communs aux scripts en ligne de commande de database/ (seed.php, reset.php).
 * L'application, elle, ouvre la base avec $app->db() (services.php).
 */

if (PHP_SAPI !== 'cli') {
    exit("Script à lancer en ligne de commande.\n");
}

/**
 * Charge l'autoload Composer et app/config/config.php (chemin de la base, fuseau horaire…).
 */
function base_config(): array
{
    static $config = null;
    if ($config === null) {
        $ds = DIRECTORY_SEPARATOR;
        $racine = dirname(__DIR__);
        if (!file_exists($racine . $ds . 'vendor' . $ds . 'autoload.php')) {
            fwrite(STDERR, "vendor/ absent : lancez d'abord « composer install ».\n");
            exit(1);
        }
        if (!file_exists($racine . $ds . 'app' . $ds . 'config' . $ds . 'config.php')) {
            fwrite(STDERR, "config.php absent : cp app/config/config_sample.php app/config/config.php\n");
            exit(1);
        }
        require_once $racine . $ds . 'vendor' . $ds . 'autoload.php';
        $app = Flight::app(); // utilisé par config.php
        $config = require $racine . $ds . 'app' . $ds . 'config' . $ds . 'config.php';
    }

    return $config;
}

/**
 * Ouvre la base SQLite (mêmes réglages que services.php) ; la crée depuis init.sql si elle n'existe pas.
 */
function base_ouvrir(): PDO
{
    $config = base_config();
    $fichier = $config['database']['file_path'];
    $nouvelle = !file_exists($fichier);

    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');

    if ($nouvelle) {
        $db->exec(file_get_contents($config['database']['init_file']));
        echo "Base créée depuis init.sql : $fichier\n";
    }

    return $db;
}

/**
 * Date au format de la base (ISO 8601 UTC, « AAAA-MM-JJ HH:MM:SS »).
 */
function base_date(int $timestamp): string
{
    return gmdate('Y-m-d H:i:s', $timestamp);
}
