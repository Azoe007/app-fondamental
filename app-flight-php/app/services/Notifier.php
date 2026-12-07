<?php

declare(strict_types=1);

namespace app\services;

use app\models\NotificationModel;
use app\models\UtilisateurModel;
use Flight;
use Throwable;
use Tracy\Debugger;

/**
 * Notifications (R-01). Même signature que le bouchon de I-10 : les appels déjà écrits (emprunt, rôle,
 * mot de passe…) créent maintenant de vraies notifications, sans avoir été modifiés.
 */
class Notifier
{
    /**
     * Crée la notification in-app, et l'envoie aussi par e-mail si l'utilisateur l'a demandé (paramètres, P-04).
     * Un échec d'e-mail ne bloque jamais l'action qui a déclenché la notification.
     */
    public static function envoyer(int $userId, string $message, ?string $lien = null): void
    {
        $db = Flight::db();
        (new NotificationModel($db))->creer($userId, $message, $lien);

        $utilisateur = (new UtilisateurModel($db))->trouverParId($userId);
        if ($utilisateur === null || (int) $utilisateur['notif_email'] !== 1 || (int) $utilisateur['actif'] !== 1) {
            return;
        }
        try {
            $url = rtrim(Flight::get('config')['url'], '/');
            Mailer::envoyer($utilisateur['email'], t('notifications.mail_sujet'), Flight::view()->fetch('emails/notification', [
                'prenom' => $utilisateur['prenom'],
                'message' => $message,
                'lien' => $lien === null ? $url . '/notifications' : $url . $lien,
            ]));
        } catch (Throwable $e) {
            Debugger::log('Notification par e-mail impossible : ' . $e->getMessage(), 'mails');
        }
    }

    /**
     * Nombre de notifications non lues de l'utilisateur connecté (compteur du menu).
     */
    public static function nonLues(): int
    {
        $id = Auth::id();

        return $id === null ? 0 : (new NotificationModel(Flight::db()))->compter($id, true);
    }
}
