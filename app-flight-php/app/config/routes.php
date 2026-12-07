<?php

use flight\Engine;
use flight\net\Router;


/* use — Ayman */
use app\middlewares\ConnecteMiddleware;
use app\middlewares\RoleMiddleware;
use app\services\Auth;
use app\services\Notifier;
use app\services\Policy;
use app\controllers\AuthController;

/* use — Tahina */


/**
 * @var Router $router
 * @var Engine $app
 */

// Chacun ajoute ses routes UNIQUEMENT dans sa section (évite les conflits Git).
// Les routes fixes (/livres/nouveau) avant les routes à paramètre (/livres/@id:[0-9]+).

/* ===== Accueil & navigation — Tahina ===== */
// page d'accueil (provisoire, remplacée en N-01)
$router->get('/', function () {
    render_page('index', [], t('commun.accueil.titre'));
});

/* ===== Authentification — Ayman ===== */
// public
$router->get('/inscription', [AuthController::class, 'formulaireInscription']);
$router->post('/inscription', [AuthController::class, 'inscrire']);
$router->get('/connexion', [AuthController::class, 'formulaireConnexion']);
$router->post('/connexion', [AuthController::class, 'connecter']);
$router->post('/deconnexion', [AuthController::class, 'deconnecter'])->addMiddleware(new ConnecteMiddleware($app));

/* ===== Profil & paramètres — Ayman ===== */

/* ===== Livres (catalogue, fiche, formulaire, suppression) — Tahina ===== */

/* ===== Emprunts — Ayman ===== */

/* ===== Notifications — Ayman ===== */

/* ===== Tableau de bord — Tahina ===== */

/* ===== Administration : catégories, emprunts — Ayman ===== */

/* ===== Administration : utilisateurs, corbeille, journal — Tahina ===== */
