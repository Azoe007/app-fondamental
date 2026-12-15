<?php

use app\api\v1\LivreControllerV1;

// API REST — chargée depuis app/config/routes.php
Flight::group('/api/v1', function () {
    Flight::route('GET /livres',             [LivreControllerV1::class, 'lister']);
    Flight::route('GET /livres/@id:[0-9]+',  [LivreControllerV1::class, 'lire']);
});
