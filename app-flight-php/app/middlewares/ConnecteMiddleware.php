<?php

declare(strict_types=1);

namespace app\middlewares;

use app\services\Auth;
use flight\Engine;


/**
 * Laisse passer seulement les utilisateurs connectés. Sinon, redirige vers la page de connexion.
 */

class ConnecteMiddleware {
    public function __construct (private Engine $app) {}
    public function before (array $params): void {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            exit;
        }
    }
}
