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

    /** Champs obligatoires pour créer ou remplacer un livre (vérification complète : partie 5). */
    private const OBLIGATOIRES = ['titre', 'nb_exemplaires', 'categorie_id', 'auteur_id', 'statut'];

    // POST /api/v1/livres : 201 + Location, 400 si le corps est invalide
    public static function creer(): void
    {
        $data = self::corpsJson();
        if ($data === null) {
            return;
        }

        $id = self::modele()->creer(self::donnees($data));
        Journal::log('creer', 'livre', $id, ['titre' => $data['titre'], 'source' => 'api']);

        Flight::response()->header('Location', "/api/v1/livres/$id");
        Reponse::ok(self::modele()->trouver($id), 201);
    }

    // PUT /api/v1/livres/@id : remplace le livre ; 200, 400 ou 404
    public static function modifier(string $id): void
    {
        $livre = self::livreExistant((int) $id); // existence vérifiée AVANT de lire le corps
        if ($livre === null) {
            return;
        }
        $data = self::corpsJson();
        if ($data === null) {
            return;
        }

        self::modele()->modifier((int) $livre['id'], self::donnees($data));
        Journal::log('modifier', 'livre', (int) $livre['id'], ['source' => 'api']);
        Reponse::ok(self::modele()->trouver((int) $livre['id']));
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
     * Corps JSON de la requête, avec les champs obligatoires présents ; sinon répond 400 et renvoie null.
     * On lit le corps brut (getBody) : $_POST est vide quand on envoie du JSON.
     */
    private static function corpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        $manquants = array_values(array_filter(self::OBLIGATOIRES, fn ($champ) => !isset($data[$champ]) || $data[$champ] === ''));
        if ($manquants !== []) {
            Reponse::erreur('Champs obligatoires manquants : ' . implode(', ', $manquants), 400);
            return null;
        }

        return $data;
    }

    /** Données du corps JSON ramenées aux colonnes du livre (les champs inconnus sont ignorés). */
    private static function donnees(array $data): array
    {
        $vide = fn ($v) => $v === null || $v === '';

        return [
            'titre' => trim((string) $data['titre']),
            'isbn' => $vide($data['isbn'] ?? null) ? null : strtoupper(str_replace(['-', ' '], '', (string) $data['isbn'])),
            'resume' => $vide($data['resume'] ?? null) ? null : (string) $data['resume'],
            'annee' => $vide($data['annee'] ?? null) ? null : (int) $data['annee'],
            'nb_exemplaires' => (int) $data['nb_exemplaires'],
            'categorie_id' => (int) $data['categorie_id'],
            'auteur_id' => (int) $data['auteur_id'],
            'statut' => (string) $data['statut'],
        ];
    }
}
