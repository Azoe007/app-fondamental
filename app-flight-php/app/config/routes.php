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
use app\controllers\CategorieController;
use app\controllers\DemandeController;
use app\controllers\EmpruntController;
use app\controllers\NotificationController;
use app\controllers\ProfilController;

/* use — Tahina */
use app\controllers\AccueilController;
use app\controllers\CorbeilleController;
use app\controllers\DashboardController;
use app\controllers\JournalController;
use app\controllers\LivreController;
use app\controllers\UtilisateurAdminController;


/**
 * @var Router $router
 * @var Engine $app
 */

// Chacun ajoute ses routes UNIQUEMENT dans sa section (évite les conflits Git).
// Les routes fixes (/livres/nouveau) avant les routes à paramètre (/livres/@id:[0-9]+).

/* ===== Accueil & navigation — Tahina ===== */
$router->get('/', [AccueilController::class, 'index']);

/* ===== Authentification — Ayman ===== */
// public
$router->get('/inscription', [AuthController::class, 'formulaireInscription']);
$router->post('/inscription', [AuthController::class, 'inscrire']);
$router->get('/connexion', [AuthController::class, 'formulaireConnexion']);
$router->post('/connexion', [AuthController::class, 'connecter']);
$router->post('/deconnexion', [AuthController::class, 'deconnecter'])->addMiddleware(new ConnecteMiddleware($app));
$router->get('/verifier-email/@jeton:[a-f0-9]+', [AuthController::class, 'verifierEmail']); // public : lien de l'e-mail
$router->post('/verifier-email/renvoyer', [AuthController::class, 'renvoyerVerification'])->addMiddleware(new ConnecteMiddleware($app));
$router->get('/mot-de-passe-oublie', [AuthController::class, 'formulaireOubli']);
$router->post('/mot-de-passe-oublie', [AuthController::class, 'demanderReinitialisation']);
$router->get('/reinitialiser/@jeton:[a-f0-9]+', [AuthController::class, 'formulaireReinitialisation']);
$router->post('/reinitialiser/@jeton:[a-f0-9]+', [AuthController::class, 'reinitialiser']);

/* ===== Profil & paramètres — Ayman ===== */
$router->group('', function (Router $router) {
    $router->get('/profil', [ProfilController::class, 'profil']);
    $router->post('/profil', [ProfilController::class, 'modifierInfos']);
    $router->post('/profil/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);
    $router->post('/profil/email', [ProfilController::class, 'demanderChangementEmail']);
    $router->get('/parametres', [ProfilController::class, 'parametres']);
    $router->post('/parametres', [ProfilController::class, 'enregistrerParametres']);
}, [new ConnecteMiddleware($app)]);
$router->get('/profil/email/confirmer/@jeton:[a-f0-9]+', [ProfilController::class, 'confirmerChangementEmail']); // public : lien de l'e-mail

/* ===== Livres (catalogue, fiche, formulaire, suppression) — Tahina ===== */
// Public : catalogue, recherche instantanée (fragment HTML), fiche
$router->get('/livres', [LivreController::class, 'catalogue']);
$router->get('/livres/recherche', [LivreController::class, 'recherche']);
// Auteur et admin : création (routes fixes déclarées avant /livres/@id)
$router->group('/livres', function (Router $router) {
    $router->get('/nouveau', [LivreController::class, 'nouveau']);
    $router->post('', [LivreController::class, 'creer']);
    // Modification et suppression : en plus, Policy vérifie la propriété du livre (403 sinon)
    $router->get('/@id:[0-9]+/modifier', [LivreController::class, 'modifier']);
    $router->post('/@id:[0-9]+', [LivreController::class, 'enregistrer']);
    $router->get('/@id:[0-9]+/supprimer', [LivreController::class, 'confirmerSuppression']);
    $router->post('/@id:[0-9]+/supprimer', [LivreController::class, 'supprimer']);
    $router->post('/@id:[0-9]+/annuler-suppression', [LivreController::class, 'annulerSuppression']);
}, [new ConnecteMiddleware($app), new RoleMiddleware($app, ['auteur', 'admin'])]);
$router->get('/livres/@id:[0-9]+', [LivreController::class, 'fiche']);

/* ===== Emprunts — Ayman ===== */
$router->get('/mes-emprunts', [EmpruntController::class, 'mesEmprunts'])->addMiddleware(new ConnecteMiddleware($app));

/* ===== Demandes d'emprunt (sélection / panier) — Ayman ===== */
$router->group('', function (Router $router) {
    $router->get('/panier', [DemandeController::class, 'panier']);
    $router->post('/panier/ajouter/@id:[0-9]+', [DemandeController::class, 'ajouter']);
    $router->post('/panier/lignes/@id:[0-9]+/retirer', [DemandeController::class, 'retirer']);
    $router->post('/panier/envoyer', [DemandeController::class, 'envoyer']);
    $router->get('/mes-demandes', [DemandeController::class, 'mesDemandes']);
    $router->get('/demandes/@id:[0-9]+', [DemandeController::class, 'fiche']);
    $router->post('/demandes/@id:[0-9]+/annuler', [DemandeController::class, 'annuler']);
}, [new ConnecteMiddleware($app)]);

/* ===== Notifications — Ayman ===== */
$router->group('/notifications', function (Router $router) {
    $router->get('', [NotificationController::class, 'liste']);
    $router->post('/tout-lu', [NotificationController::class, 'toutMarquerLu']);
    $router->post('/@id:[0-9]+/lu', [NotificationController::class, 'marquerLue']);
}, [new ConnecteMiddleware($app)]);

/* ===== Tableau de bord — Tahina ===== */
$router->get('/tableau-de-bord', [DashboardController::class, 'index'])->addMiddleware(new ConnecteMiddleware($app));

/* ===== Administration : catégories, emprunts — Ayman ===== */
$router->group('/admin', function (Router $router) {
    $router->get('/demandes', [DemandeController::class, 'listeAdmin']);
    $router->post('/demandes/@id:[0-9]+/preparer', [DemandeController::class, 'preparer']);
    $router->post('/demandes/@id:[0-9]+/remettre', [DemandeController::class, 'remettre']);
    $router->get('/emprunts', [EmpruntController::class, 'listeAdmin']);
    $router->post('/emprunts/@id:[0-9]+/retour', [EmpruntController::class, 'rendre']);

    $router->get('/categories', [CategorieController::class, 'liste']);
    $router->post('/categories', [CategorieController::class, 'creer']);
    $router->get('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'modifier']);
    $router->post('/categories/@id:[0-9]+', [CategorieController::class, 'renommer']);
    $router->get('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'confirmerSuppression']);
    $router->post('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'supprimer']);
}, [new ConnecteMiddleware($app), new RoleMiddleware($app, ['admin'])]);

/* ===== Administration : utilisateurs, corbeille, journal — Tahina ===== */
$router->group('/admin', function (Router $router) {
    $router->get('/utilisateurs', [UtilisateurAdminController::class, 'liste']);
    $router->get('/utilisateurs/@id:[0-9]+', [UtilisateurAdminController::class, 'fiche']);
    $router->post('/utilisateurs/@id:[0-9]+/role', [UtilisateurAdminController::class, 'changerRole']);
    $router->post('/utilisateurs/@id:[0-9]+/actif', [UtilisateurAdminController::class, 'changerActif']);

    $router->get('/corbeille', [CorbeilleController::class, 'liste']);
    $router->post('/corbeille/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurer']);
    $router->get('/corbeille/@id:[0-9]+/supprimer', [CorbeilleController::class, 'confirmer']);
    $router->post('/corbeille/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimer']);

    $router->get('/journal', [JournalController::class, 'liste']);
}, [new ConnecteMiddleware($app), new RoleMiddleware($app, ['admin'])]);

require __DIR__ . '/../api/routes.php';
