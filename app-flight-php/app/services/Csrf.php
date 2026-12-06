<?php

declare(strict_types=1);

namespace app\services;

use Flight;

/**
 * Jeton anti-CSRF : un secret par session, recopié dans chaque formulaire POST.
 */
class Csrf
{
    public static function jeton(): string
    {
        $session = Flight::session();
        $jeton = $session->get('_csrf');
        if ($jeton === null) {
            $jeton = bin2hex(random_bytes(32));
            $session->set('_csrf', $jeton);
        }

        return $jeton;
    }

    public static function verifier(?string $jeton): bool
    {
        $attendu = Flight::session()->get('_csrf');

        return is_string($jeton)
            && is_string($attendu)
            && hash_equals($attendu, $jeton);
    }
}
