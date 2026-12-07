<?php

declare(strict_types=1);

namespace app\middlewares;

use app\services\Auth;
use Flight;
use flight\Engine;

/**
 * Laisse passer seulement les utilisateurs connectés. Sinon, redirige vers la page de connexion
 * en retenant la page demandée, pour y revenir après la connexion.
 */
class ConnecteMiddleware
{
    public function __construct(private Engine $app)
    {
    }

    public function before(array $params): void
    {
        if (!Auth::check()) {
            if ($this->app->request()->method === 'GET') {
                Flight::session()->set('apres_connexion', $this->app->request()->url);
            }
            $this->app->redirect('/connexion');
            exit;
        }
    }
}
