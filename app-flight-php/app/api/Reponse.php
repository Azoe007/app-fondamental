<?php

namespace app\api;

use Flight;

/**
 * Réponses JSON de l'API : un seul endroit pour le format, au lieu de répéter Flight::json() partout.
 */
class Reponse
{
    /** Réponse réussie : 200 par défaut, 201 pour une création. */
    public static function ok(mixed $data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    /** Erreur au format v1 : { "erreur": "message" }. */
    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }

    /**
     * Erreur au format v2 : { "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }.
     * Le code est fixe et lisible par un programme ; le message est pour un humain.
     *
     * @param ?array $champs [champ => message], seulement pour les erreurs de validation
     */
    public static function erreurV2(string $code, string $message, int $statutHttp, ?array $champs = null): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs !== null) {
            $erreur['champs'] = $champs;
        }
        Flight::json(['erreur' => $erreur], $statutHttp);
    }

    /** Succès sans corps (204), par exemple après une suppression. */
    public static function vide(): void
    {
        Flight::halt(204, '');
    }

        /** L'adresse demandée est-elle sous /api ? (pour répondre en JSON au lieu des pages HTML) */
    public static function estApi(): bool
    {
        $chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?? '';

        return $chemin === '/api' || str_starts_with($chemin, '/api/');
    }

    /** L'adresse demandée est-elle sous /api/v2 ? (pour choisir le format des erreurs globales 404 / 405) */
    public static function estV2(): bool
    {
        $chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?? '';

        return $chemin === '/api/v2' || str_starts_with($chemin, '/api/v2/');
    }
}
