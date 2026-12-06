<?php

declare(strict_types=1);

namespace app\services;

use Tracy\Debugger;

/**
 * Notifications.
 * BOUCHON (I-10) : écrit dans app/log/notifications.log. Remplacé en R-01, avec la même signature.
 */
class Notifier
{
    public static function envoyer(int $userId, string $message, ?string $lien = null): void
    {
        $texte = "Pour l'utilisateur $userId : $message" . ($lien !== null ? " ($lien)" : '');
        Debugger::log($texte, 'notifications');
    }
}
