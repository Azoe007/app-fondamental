<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\LivreModel;
use Flight;

class LivreControllerV1
{
    private static function modele(): LivreModel
    {
        return new LivreModel(Flight::db());
    }

    public static function lister(): void
    {
        Reponse::ok(self::modele()->lister());
    }

    // Flight transmet l'id de l'URL sous forme de texte
    public static function lire(string $id): void
    {
        $livre = self::modele()->trouver((int) $id);

        // trouver() renvoie aussi les livres à la corbeille et les brouillons : invisibles pour l'API publique
        if ($livre === null || $livre['supprime_le'] !== null || $livre['statut'] !== 'publie') {
            Reponse::erreur('Livre introuvable', 404);
            return;
        }

        Reponse::ok($livre);
    }
}
