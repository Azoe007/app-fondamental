<?php

use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// page d'accueil (provisoire)
$router->get('/', function () use ($app) {
    $app->render('index');
});
