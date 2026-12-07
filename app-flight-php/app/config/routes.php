<?php

use flight\Engine;
use flight\net\Router;


/* use — Ayman */
use app\middlewares\ConnecteMiddleware;
use app\middlewares\RoleMiddleware;
use app\services\Auth;
use app\services\Notifier;
use app\services\Policy;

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
// TEST I-12 (à supprimer)
$router->get('/test-emprunts', function () use ($app) {
    $emprunts = new \app\models\EmpruntModel($app->db());
    foreach ([
        'tous' => [],
        'en_cours' => ['statut' => 'en_cours'],
        'en_retard' => ['statut' => 'en_retard'],
        'rendu' => ['statut' => 'rendu'],
        'lecteur 4' => ['utilisateur_id' => 4],
        'q=Fara' => ['q' => 'Fara'],
        'ce mois-ci' => ['du' => gmdate('Y-m-01')],
    ] as $nom => $filtres) {
        echo "$nom : " . $emprunts->compter($filtres) . '<br>';
    }
    $p = \app\services\Paginator::depuisRequete($emprunts->compter([]), 10);
    foreach ($emprunts->filtrer([], $p) as $e) {
        echo e($e['emprunte_le'] . ' — ' . $e['livre_titre'] . ' — ' . $e['emprunteur'] . ' — ' . $e['statut']) . '<br>';
    }
    Flight::render('partials/pagination', ['paginator' => $p]);
});


/* ===== Profil & paramètres — Ayman ===== */

/* ===== Livres (catalogue, fiche, formulaire, suppression) — Tahina ===== */

/* ===== Emprunts — Ayman ===== */

/* ===== Notifications — Ayman ===== */

/* ===== Tableau de bord — Tahina ===== */

/* ===== Administration : catégories, emprunts — Ayman ===== */

/* ===== Administration : utilisateurs, corbeille, journal — Tahina ===== */
