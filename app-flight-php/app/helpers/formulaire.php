<?php

// Fonctions des formulaires : csrf_field(), old(), erreur(), abort() — écrites par Ayman (I-06, I-07)

function abort (int $code): never {
    $app = Flight::app();
    $vue = in_array($code, [403, 404], true) ? (string) $code : '500';
    $app->halt($code, $app->view()->fetch('erreur/' . $vue));
    exit;
}