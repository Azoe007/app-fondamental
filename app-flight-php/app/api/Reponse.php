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
}
