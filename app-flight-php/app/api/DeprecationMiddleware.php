<?php

namespace app\api;

use Flight;

/**
 * Ajouté au groupe /api/v1 seulement : chaque réponse v1 annonce que la version est dépréciée,
 * la date de son retrait (Sunset) et l'adresse de la version qui la remplace (Link).
 */
class DeprecationMiddleware
{
    public function before(array $params): void
    {
        $reponse = Flight::response();
        $reponse->header('Deprecation', 'true');
        $reponse->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $reponse->header('Link', '</api/v2>; rel="successor-version"');
    }
}
