<?php

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;
use app\services\Csrf;
use flight\Session;

/*********************************************
 *         FlightPHP Service Setup           *
 *********************************************
 * This file registers services and integrations
 * for your FlightPHP application. Edit as needed.
 *
 * @var array  $config  From config.php
 * @var Engine $app     FlightPHP app instance
 **********************************************/



/*********************************************
 *           Session Service Setup           *
 *********************************************
 * To enable sessions in FlightPHP, register the session service.
 * Docs: https://docs.flightphp.com/awesome-plugins/session
 *
 * Example:
 *   $app->register('session', \flight\Session::class, [
 *       [
 *           'prefix' 		=> 'flight_session_', 	  // Prefix for the session cookie
 *           'save_path'    => 'path/to/my/sessions', // Path to save session files
 *           // ...other options...
 *       ]
 *   ]);
 *
 * For advanced options, see the plugin documentation above.
 **********************************************/

/*********************************************
 *           Tracy Debugger Setup            *
 *********************************************
 * Tracy is a powerful error handler and debugger for PHP.
 * Docs: https://tracy.nette.org/
 *
 * Key Tracy configuration options:
 *   - Debugger::enable([mode], [ip]);
 *       - mode: Debugger::Development or Debugger::Production
 *       - ip: restrict debug bar to specific IP(s)
 *   - Debugger::$logDirectory: where error logs are stored
 *   - Debugger::$strictMode: show all errors (true/E_ALL), or filter out deprecated notices
 *   - Debugger::$showBar: show/hide debug bar (auto-detected, can be forced)
 *   - Debugger::$maxLen: max length of dumped variables
 *   - Debugger::$maxDepth: max depth of dumped structures
 *   - Debugger::$editor: configure clickable file links (see docs)
 *   - Debugger::$email: send error notifications to email
 *
 * Example Tracy setups:
 *   Debugger::enable(); // Auto-detects environment
 *   Debugger::enable(Debugger::Development); // Explicitly set environment
 *   Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
 *
 * For more options, see https://tracy.nette.org/en/configuration
 **********************************************/
//Debugger::enable(); // Auto-detects environment
$app->set('config', $config);
Debugger::enable($config['mode'] === 'dev' ? Debugger::Development : Debugger::Production);
// Debugger::enable(Debugger::Development); // Explicitly set environment
// Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log'; // Log directory
Debugger::$errorTemplate = __DIR__ . $ds . '..' . $ds . 'views' . $ds . 'erreurs' . $ds . '500.php';
Debugger::$strictMode = true; // Show all errors (set to E_ALL & ~E_DEPRECATED for less noise)
// Debugger::$maxLen = 1000; // Max length of dumped variables (default: 150)
// Debugger::$maxDepth = 5; // Max depth of dumped structures (default: 3)
// Debugger::$editor = 'vscode'; // Enable clickable file links in debug bar
// Debugger::$email = 'your@email.com'; // Send error notifications
if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
	(new TracyExtensionLoader($app)); // Load FlightPHP Tracy extensions
}

/**********************************************
 *           Database Service Setup           *
 **********************************************/
// Uncomment and configure the following for your database:

// MySQL Example:
// $dsn = 'mysql:host=' . $config['database']['host'] . ';dbname=' . $config['database']['dbname'] . ';charset=utf8mb4';

// SQLite : la base est créée automatiquement au premier lancement.
$dsn = 'sqlite:' . $config['database']['file_path'];
$nouvelleBase = !file_exists($config['database']['file_path']);

// Register Flight::db() service
// In development, use PdoQueryCapture to log queries; in production, use PdoWrapper for performance.
$pdoClass = Debugger::$showBar === true ? PdoQueryCapture::class : PdoWrapper::class;
$app->register('db', $pdoClass, [ $dsn, null, null ], function (PDO $db) use ($nouvelleBase, $config) {
	$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
	$db->exec('PRAGMA foreign_keys = ON');
	if ($nouvelleBase) {
		$db->exec(file_get_contents($config['database']['init_file']));
		// Base neuve : on applique aussi les migrations (une base existante se met à jour avec php database/migrate.php)
		\app\services\Migrations::appliquer($db, dirname($config['database']['init_file']) . DIRECTORY_SEPARATOR . 'migrations');
	}
});

/**********************************************
 *         Third-Party Integrations           *
 **********************************************/
// Google OAuth Example:
// $app->register('google_oauth', Google_Client::class, [ $config['google_oauth'] ]);

// Redis Example:
// $app->register('redis', Redis::class, [ $config['redis']['host'], $config['redis']['port'] ]);

// Add more service registrations below as needed

/**********************************************
 *        JSON : accents lisibles (UTF-8)     *
 **********************************************/
// Par défaut, Flight::json() écrit les accents sous la forme é.
// On ajoute JSON_UNESCAPED_UNICODE (comme dans api.php de la V3/V4) et le charset.
$app->map('json', function ($data, int $code = 200, bool $encode = true, ?string $charset = 'utf-8', int $option = 0) use ($app) {
	$json = $encode ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | $option) : $data;
	$app->response()
		->status($code)
		->header('Content-Type', 'application/json; charset=' . $charset)
		->write($json);
});

// Adresse inconnue : page 404 HTML pour le site, JSON pour l'API (/api/v1/inconnu, /api/v9/livres…),
// au format d'erreur v2 sous /api/v2
$app->map('notFound', function() {
	if (\app\api\Reponse::estV2()) {
		\app\api\Reponse::erreurV2('ROUTE_INTROUVABLE', 'Route introuvable', 404);
		return;
	}
	if (\app\api\Reponse::estApi()) {
		\app\api\Reponse::erreur('Route introuvable', 404);
		return;
	}
	abort(404);
});

// Bonne adresse mais mauvais verbe (ex. PATCH /api/v1/livres) : 405 + en-tête Allow, en JSON pour l'API
$app->map('methodNotFound', function (\flight\net\Route $route) use ($app) {
	$app->response()->setHeader('Allow', implode(', ', $route->methods));
	$message = 'Verbe non autorisé sur cette route (autorisés : ' . implode(', ', $route->methods) . ')';
	if (\app\api\Reponse::estV2()) {
		\app\api\Reponse::erreurV2('VERBE_NON_AUTORISE', $message, 405);
		return;
	}
	if (\app\api\Reponse::estApi()) {
		\app\api\Reponse::erreur($message, 405);
		return;
	}
	$app->halt(405, 'Method Not Allowed');
});

/**********************************************
 *        Session et protection CSRF (I-07)   *
 **********************************************/
// Session gérée par le plugin flightphp/session : $app->session()->get() / set() / delete()
// (cookie HttpOnly et mode strict activés par le plugin ; SameSite ajouté ici)
if (PHP_SAPI !== 'cli') {
	ini_set('session.cookie_samesite', 'Lax');
	$app->register('session', Session::class, [[
		'save_path' => __DIR__ . $ds . '..' . $ds . 'log' . $ds . 'sessions',
		'prefix' => 'biblio_',
	]]);
	$app->session(); // démarre la session tout de suite, avant tout affichage
}

// Tout formulaire POST doit renvoyer le jeton CSRF de la session, sinon 403
// Sauf l'API (/api/...) : pas de formulaire ni de session, elle est appelée par curl ou un autre programme
$app->before('start', function () use ($app) {
	if (\app\api\Reponse::estApi()) {
		return;
	}
	if ($app->request()->method === 'POST' && !Csrf::verifier($app->request()->data->_csrf)) {
		abort(403);
	}
});
