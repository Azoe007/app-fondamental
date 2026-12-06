<?php

/*
 * Entrées du menu selon le rôle (I-05, utilisé par views/partials/menu.php).
 *   libelle : clé de traduction
 *   url     : URLs figées du contrat (une page pas encore faite renvoie 404)
 *   roles   : 'visiteur' = non connecté ; sinon lecteur / auteur / admin
 *   zone    : principal | admin | compte
 * Le menu n'est qu'un confort : chaque route reste protégée par ses middlewares.
 */

$tous = ['visiteur', 'lecteur', 'auteur', 'admin'];
$connectes = ['lecteur', 'auteur', 'admin'];

return [
    ['libelle' => 'commun.menu.accueil',         'url' => '/',                  'roles' => $tous,                'zone' => 'principal'],
    ['libelle' => 'commun.menu.catalogue',       'url' => '/livres',            'roles' => $tous,                'zone' => 'principal'],
    ['libelle' => 'commun.menu.tableau_de_bord', 'url' => '/tableau-de-bord',   'roles' => $connectes,           'zone' => 'principal'],
    ['libelle' => 'commun.menu.mes_emprunts',    'url' => '/mes-emprunts',      'roles' => $connectes,           'zone' => 'principal'],
    ['libelle' => 'commun.menu.nouveau_livre',   'url' => '/livres/nouveau',    'roles' => ['auteur', 'admin'],  'zone' => 'principal'],

    ['libelle' => 'commun.menu.categories',      'url' => '/admin/categories',   'roles' => ['admin'], 'zone' => 'admin'],
    ['libelle' => 'commun.menu.emprunts',        'url' => '/admin/emprunts',     'roles' => ['admin'], 'zone' => 'admin'],
    ['libelle' => 'commun.menu.utilisateurs',    'url' => '/admin/utilisateurs', 'roles' => ['admin'], 'zone' => 'admin'],
    ['libelle' => 'commun.menu.corbeille',       'url' => '/admin/corbeille',    'roles' => ['admin'], 'zone' => 'admin'],
    ['libelle' => 'commun.menu.journal',         'url' => '/admin/journal',      'roles' => ['admin'], 'zone' => 'admin'],

    ['libelle' => 'commun.menu.notifications',   'url' => '/notifications',     'roles' => $connectes,           'zone' => 'compte'],
    ['libelle' => 'commun.menu.profil',          'url' => '/profil',            'roles' => $connectes,           'zone' => 'compte'],
    ['libelle' => 'commun.menu.parametres',      'url' => '/parametres',        'roles' => $connectes,           'zone' => 'compte'],
    ['libelle' => 'commun.menu.connexion',       'url' => '/connexion',         'roles' => ['visiteur'],         'zone' => 'compte'],
    ['libelle' => 'commun.menu.inscription',     'url' => '/inscription',       'roles' => ['visiteur'],         'zone' => 'compte'],
];
