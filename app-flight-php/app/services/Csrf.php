<?php

declare(strict_types=1);

namespace app\services;

/**
 * Jeton anti-CSRF : un secret par session, recopié dans chaque formulaire POST.
 */
class Csrf
{
    public static function jeton(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function verifier(?string $jeton): bool
    {
        return is_string($jeton)
            && isset($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $jeton);
    }
}
