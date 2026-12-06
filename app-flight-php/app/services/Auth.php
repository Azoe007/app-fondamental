<?php

declare(strict_types=1);

namespace app\services;

use Flight;

/**
 * Utilisateur connecté.
 * BOUCHON (I-10) : renvoie config['dev_user']. Remplacé par la vraie connexion en A-02, avec les mêmes signatures.
 */
class Auth
{
    public static function user(): ?array
    {
        return Flight::get('config')['dev_user'] ?? null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id'];
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function est(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }
}
