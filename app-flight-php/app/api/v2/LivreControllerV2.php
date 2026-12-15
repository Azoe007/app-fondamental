<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\LivreModel;
use app\services\Journal;
use app\services\Validator;
use Flight;

/**
 * API v2 des livres. Même modèle et mêmes règles de validation que la v1 ; seuls changent :
 *   1. l'enveloppe            { "data": ..., "meta": ... }
 *   2. le champ date          cree_le → date_creation          (LivrePresenterV2)
 *   3. la forme du stock      exemplaires { total, disponibles } (LivrePresenterV2)
 *   4. la pagination          ?page=1&limite=10 + meta
 *   5. le filtre              ?statut=publie
 *   6. le format d'erreur     { "erreur": { "code", "message", "champs" } }
 *
 * Le corps de POST / PUT garde les mêmes champs que la v1 (titre, nb_exemplaires, categorie_id…).
 */
class LivreControllerV2
{
    public const LIMITE_PAR_DEFAUT = 10;
    public const LIMITE_MAX = 100;

    private static function modele(): LivreModel
    {
        return new LivreModel(Flight::db());
    }

    // GET /api/v2/livres?page=1&limite=10&statut=publie
    public static function lister(): void
    {
        $query = Flight::request()->query->getData();
        $erreurs = Validator::valider($query, [
            'page'   => 'entier|entre:1,1000000',
            'limite' => 'entier|entre:1,' . self::LIMITE_MAX,
            'statut' => 'in:publie,brouillon',
        ]);
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', 'Paramètres de la requête invalides', 400, $erreurs);
            return;
        }

        $page = (int) ($query['page'] ?? 1);
        $limite = (int) ($query['limite'] ?? self::LIMITE_PAR_DEFAUT);
        $statut = ($query['statut'] ?? '') === '' ? null : $query['statut'];

        $livres = self::modele()->lister($statut, $limite, ($page - 1) * $limite);
        Reponse::ok([
            'data' => array_map([LivrePresenterV2::class, 'presenter'], $livres),
            'meta' => [
                'page'   => $page,
                'limite' => $limite,
                'total'  => self::modele()->compter(['statut' => $statut]), // même WHERE que lister()
            ],
        ]);
    }

    // GET /api/v2/livres/@id
    public static function lire(string $id): void
    {
        $livre = self::modele()->trouver((int) $id);

        // Comme en v1 : livres à la corbeille et brouillons invisibles pour l'API publique
        if ($livre === null || $livre['supprime_le'] !== null || $livre['statut'] !== 'publie') {
            self::introuvable();
            return;
        }

        Reponse::ok(['data' => LivrePresenterV2::presenter($livre)]);
    }

    // POST /api/v2/livres : 201 + Location, 400 si le corps est invalide
    public static function creer(): void
    {
        $saisie = self::saisieValide(null);
        if ($saisie === null) {
            return;
        }

        $id = self::modele()->creer(LivreModel::preparer($saisie));
        Journal::log('creer', 'livre', $id, ['titre' => $saisie['titre'], 'source' => 'api v2']);

        Flight::response()->header('Location', "/api/v2/livres/$id");
        Reponse::ok(['data' => LivrePresenterV2::presenter(self::modele()->trouver($id))], 201);
    }

    // PUT /api/v2/livres/@id : remplace le livre ; 200, 400 ou 404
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
        Journal::log('modifier', 'livre', (int) $livre['id'], ['source' => 'api v2']);
        Reponse::ok(['data' => LivrePresenterV2::presenter(self::modele()->trouver((int) $livre['id']))]);
    }

    // DELETE /api/v2/livres/@id : mise à la corbeille ; 204, 404 ou 409
    public static function supprimer(string $id): void
    {
        $livre = self::livreExistant((int) $id);
        if ($livre === null) {
            return;
        }
        if ((int) $livre['en_cours'] > 0) {
            Reponse::erreurV2('CONFLIT', 'Livre en cours d\'emprunt ou réservé : suppression impossible', 409);
            return;
        }

        self::modele()->mettreALaCorbeille((int) $livre['id']);
        Journal::log('supprimer', 'livre', (int) $livre['id'], ['titre' => $livre['titre'], 'source' => 'api v2']);
        Reponse::vide();
    }

    private static function introuvable(): void
    {
        Reponse::erreurV2('INTROUVABLE', 'Livre introuvable', 404);
    }

    /** Le livre s'il existe et n'est pas à la corbeille ; sinon répond 404 et renvoie null. */
    private static function livreExistant(int $id): ?array
    {
        $livre = self::modele()->trouver($id);
        if ($livre === null || $livre['supprime_le'] !== null) {
            self::introuvable();
            return null;
        }

        return $livre;
    }

    /**
     * Corps JSON validé avec les MÊMES règles que la v1 et le site (LivreModel::valider).
     * Sinon répond 400 avec le détail champ par champ dans "champs" et renvoie null.
     */
    private static function saisieValide(?array $livre): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('JSON_INVALIDE', 'Corps JSON invalide', 400);
            return null;
        }
        $saisie = LivreModel::normaliser($data);
        $erreurs = self::modele()->valider($saisie, $livre);
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', 'Certains champs sont invalides', 400, $erreurs);
            return null;
        }

        return $saisie;
    }
}
