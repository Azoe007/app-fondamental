<?php

use app\api\v1\LivreControllerV1;
use app\api\v2\LivreControllerV2;
use app\api\DeprecationMiddleware;


// API REST — chargée depuis app/config/routes.php

// v1 : contrat figé, ne plus modifier les réponses
Flight::group('/api/v1', function () {
    Flight::route('GET /livres',             [LivreControllerV1::class, 'lister']);
    Flight::route('GET /livres/@id:[0-9]+',  [LivreControllerV1::class, 'lire']);
    Flight::route('POST /livres',            [LivreControllerV1::class, 'creer']);
    Flight::route('PUT /livres/@id:[0-9]+',  [LivreControllerV1::class, 'modifier']);
    Flight::route('DELETE /livres/@id:[0-9]+', [LivreControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

// v2 : enveloppe { data, meta }, pagination, filtre ?statut=, erreurs détaillées
Flight::group('/api/v2', function () {
    Flight::route('GET /livres',             [LivreControllerV2::class, 'lister']);
    Flight::route('GET /livres/@id:[0-9]+',  [LivreControllerV2::class, 'lire']);
    Flight::route('POST /livres',            [LivreControllerV2::class, 'creer']);
    Flight::route('PUT /livres/@id:[0-9]+',  [LivreControllerV2::class, 'modifier']);
    Flight::route('DELETE /livres/@id:[0-9]+', [LivreControllerV2::class, 'supprimer']);
});
