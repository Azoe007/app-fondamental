<?php

declare(strict_types=1);

namespace app\middlewares;

use app\services\Auth;
use flight\Engine;

/**
 * Laisse passer seulement les rôles autorisés ; sinon page 403.
 */
class RoleMiddleware
{
    public function __construct(private Engine $app, private array $roles)
    {
    }

    public function before(array $params): void
    {
        if (!Auth::est(...$this->roles)) {
            abort(403);
        }
    }
}
