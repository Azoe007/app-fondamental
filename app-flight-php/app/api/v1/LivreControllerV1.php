<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\LivreModel;
use app\services\Journal;
use Flight;

class LivreControllerV1
{
    private static function modele(): LivreModel
    {
        return new LivreModel(Flight::db());
    }

    public static function lister(): void
    {
        Reponse::ok(array_map([LivrePresenterV1::class, 'presenterListe'], self::modele()->lister()));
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

        Reponse::ok(LivrePresenterV1::presenter($livre));
    }

    // POST /api/v1/livres : 201 + Location, 400 si le corps est invalide
    public static function creer(): void
    {
        $saisie = self::saisieValide(null);
        if ($saisie === null) {
            return;
        }

        $id = self::modele()->creer(LivreModel::preparer($saisie));
        Journal::log('creer', 'livre', $id, ['titre' => $saisie['titre'], 'source' => 'api']);

        Flight::response()->header('Location', "/api/v1/livres/$id");
        Reponse::ok(LivrePresenterV1::presenter(self::modele()->trouver($id)), 201);
    }

    // PUT /api/v1/livres/@id : remplace le livre ; 200, 400 ou 404
    public static function modifier(string $id): void
    {
        $livre = self::livreExistant((int) $id); // existence vérifiée AVANT de lire le corps
        if ($livre === null) {
            return;
        }
        $saisie = self::saisieValide($livre);
        if ($saisie === null) {
            return;
        }

        self::modele()->modifier((int) $livre['id'], LivreModel::preparer($saisie));
        Journal::log('modifier', 'livre', (int) $livre['id'], ['source' => 'api']);
        Reponse::ok(LivrePresenterV1::presenter(self::modele()->trouver((int) $livre['id'])));
    }

    // DELETE /api/v1/livres/@id : mise à la corbeille, comme sur le site ; 204, 404 ou 409
    public static function supprimer(string $id): void
    {
        $livre = self::livreExistant((int) $id);
        if ($livre === null) {
            return;
        }
        // Même règle que le site : pas de corbeille pour un livre emprunté ou mis de côté pour une demande
        if ((int) $livre['en_cours'] > 0) {
            Reponse::erreur('Livre en cours d\'emprunt ou réservé : suppression impossible', 409);
            return;
        }

        self::modele()->mettreALaCorbeille((int) $livre['id']);
        Journal::log('supprimer', 'livre', (int) $livre['id'], ['titre' => $livre['titre'], 'source' => 'api']);
        Reponse::vide();
    }

    /** Le livre s'il existe et n'est pas à la corbeille ; sinon répond 404 et renvoie null. */
    private static function livreExistant(int $id): ?array
    {
        $livre = self::modele()->trouver($id);
        if ($livre === null || $livre['supprime_le'] !== null) {
            Reponse::erreur('Livre introuvable', 404);
            return null;
        }

        return $livre;
    }

    /**
     * Corps JSON lu, normalisé et validé avec les MÊMES règles que le formulaire du site (LivreModel::valider).
     * Sinon répond 400 au format v1 { "erreur": "champ : message ; …" } et renvoie null.
     * On lit le corps brut (getBody) : $_POST est vide quand on envoie du JSON.
     */
    private static function saisieValide(?array $livre): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        $saisie = LivreModel::normaliser($data);
        $erreurs = self::modele()->valider($saisie, $livre);
        if ($erreurs !== []) {
            $morceaux = [];
            foreach ($erreurs as $champ => $message) {
                $morceaux[] = "$champ : $message";
            }
            Reponse::erreur(implode(' ; ', $morceaux), 400);
            return null;
        }

        return $saisie;
    }
}
