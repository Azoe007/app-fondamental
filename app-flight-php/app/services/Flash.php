<?php

declare(strict_types=1);

namespace app\services;

use Flight;

/**
 * Messages affichés une seule fois, après une redirection (succès, erreur, info).
 */
class Flash
{

    public static function succes(string $message): void
    {
        self::ajouter('succes', $message);
    }

    public static function erreur(string $message): void
    {
        self::ajouter('erreur', $message);
    }

    public static function info(string $message): void
    {
        self::ajouter('info', $message);
    }

    /**
     * Renvoie les messages en attente et les efface (ils ne s'affichent qu'une fois).
     */
    public static function recuperer(): array
    {
        $session = Flight::session();
        $messages = $session->get('_flash', []);
        $session->delete('_flash');

        return $messages;
    }

    private static function ajouter(string $type, string $message): void
    {
        $session = Flight::session();
        $messages = $session->get('_flash', []);
        $messages[] = ['type' => $type, 'message' => $message];
        $session->set('_flash', $messages);
    }
}
