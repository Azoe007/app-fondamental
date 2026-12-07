<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\NotificationModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Paginator;
use flight\Engine;

/**
 * Page des notifications (R-01) de l'utilisateur connecté.
 */
class NotificationController
{
    private NotificationModel $notifications;

    public function __construct(private Engine $app)
    {
        $this->notifications = new NotificationModel($app->db());
    }

    // GET /notifications
    public function liste(): void
    {
        $id = (int) Auth::id();
        $parPage = max(5, min(100, (int) (Auth::user()['par_page'] ?? 20)));
        $paginator = Paginator::depuisRequete($this->notifications->compter($id), $parPage);

        $titre = t('notifications.titre');
        render_page('notifications/liste', [
            'notifications' => $this->notifications->lister($id, $paginator),
            'paginator' => $paginator,
            'nonLues' => $this->notifications->compter($id, true),
        ], $titre, [$titre => null]);
    }

    // POST /notifications/@id/lu : marque lue puis ouvre le lien de la notification (s'il est interne)
    public function marquerLue(string $id): void
    {
        $notification = $this->notifications->trouver((int) $id, (int) Auth::id());
        if ($notification === null) {
            abort(404); // inexistante, ou celle d'un autre : on ne le dit pas
        }

        $this->notifications->marquerLue((int) $id, (int) Auth::id());
        $lien = (string) ($notification['lien'] ?? '');
        $this->app->redirect(str_starts_with($lien, '/') && !str_starts_with($lien, '//') ? $lien : '/notifications');
    }

    // POST /notifications/tout-lu
    public function toutMarquerLu(): void
    {
        $n = $this->notifications->toutMarquerLu((int) Auth::id());
        Flash::succes(t('notifications.tout_lu_ok', ['n' => $n]));
        $this->app->redirect('/notifications');
    }
}
