<?php

/**********************************************
 *      FlightPHP Skeleton Sample Config      *
 **********************************************
 *
 * Copy this file to config.php and update values as needed.
 * All settings are required unless marked as optional.
 *
 * Example:
 *   cp app/config/config_sample.php app/config/config.php
 *
 * This file is NOT tracked by git. Store sensitive credentials here.
 **********************************************/

/**********************************************
 *         Application Environment            *
 **********************************************/
// Set your timezone (e.g., 'America/New_York', 'UTC')
date_default_timezone_set('Indian/Antananarivo'); // heure de Madagascar (UTC+3) à l'affichage ; la base reste en UTC

// Error reporting level (E_ALL recommended for development)
error_reporting(E_ALL);

// Character encoding
if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Default Locale Change as needed or feel free to remove.
if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'en_US.UTF-8');
}

/**********************************************
 *           FlightPHP Core Settings          *
 **********************************************/

// Get the $app var to use below
if (empty($app) === true) {
	$app = Flight::app();
}

// This autoloads your code in the app directory so you don't have to require_once everything
// You'll need to namespace your classes with "app\folder\" to include them properly
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// Core config variables
$app->set('flight.base_url', '/',);           // Base URL for your app. Change if app is in a subdirectory (e.g., '/myapp/')
$app->set('flight.case_sensitive', false);    // Set true for case sensitive routes. Default: false
$app->set('flight.log_errors', true);         // Log errors to file. Recommended: true in production
$app->set('flight.handle_errors', false);     // Let Tracy handle errors if false. Set true to use Flight's error handler
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views'); // Path to views/templates
$app->set('flight.views.extension', '.php');  // View file extension (e.g., '.php', '.latte')
$app->set('flight.content_length', false);    // Send content length header. Usually false unless required by proxy

// Generate a CSP nonce for each request and store in $app
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

/**********************************************
 *           User Configuration               *
 **********************************************/
return [
	'mode' => 'dev',
	'langue' => 'fr', // 'fr' or 'en'

	// Durées de session en secondes (utilisées en A-02) : 30 min d'inactivité, 8 h maximum
	'session' => [
		'inactivite' => 1800,
		'duree_max' => 28800,
	],

	// Adresse de l'application : sert à construire les liens envoyés par e-mail
	'url' => 'http://localhost:8000',

	// Envoi des e-mails (A-04), avec PHPMailer
	//   'transport' => 'fichier' : aucun envoi, chaque e-mail est écrit dans app/log/mails/
	//   'transport' => 'smtp'    : vrai envoi. Gmail : smtp.gmail.com, port 587, 'tls',
	//                              utilisateur = votre adresse Gmail, mot de passe = mot de passe D'APPLICATION (16 caractères)
	// Ne JAMAIS écrire le vrai mot de passe ici : seulement dans votre config.php (ignoré par Git).
	'mail' => [
		'transport' => 'fichier',
		'hote' => 'smtp.gmail.com',
		'port' => 587,
		'securite' => 'tls',
		'utilisateur' => '',
		'mot_de_passe' => '',
		'expediteur' => '',          // vide = l'adresse 'utilisateur'
		'nom_expediteur' => 'Bibliothèque',
	],

	/**************************************
	 *         Database Settings          *
	 **************************************/
	'database' => [
		// SQLite (comme les versions V1 à V4) : un simple fichier, créé
		// automatiquement au premier lancement à partir de init_file.
		'file_path' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'database' . $ds . 'data.sqlite',
		'init_file' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'database' . $ds . 'init.sql',
	],

	// Google OAuth Credentials
	// 'google_oauth' => [
	//     'client_id'     => 'your_client_id',     // Google API client ID
	//     'client_secret' => 'your_client_secret', // Google API client secret
	//     'redirect_uri'  => 'your_redirect_uri',  // Redirect URI for OAuth callback
	// ],

	// Add more configuration sections below as needed
];
