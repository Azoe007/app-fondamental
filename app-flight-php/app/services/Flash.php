<?php

declare(strict_types=1);

namespace app\services;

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
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $messages;
    }

    private static function ajouter(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}
