<?php

declare(strict_types=1);

namespace app\controllers;

use app\services\Journal;
use app\services\Paginator;
use flight\Engine;

/**
 * Journal des actions (règle métier 7) : qui a fait quoi, quand — Tahina.
 * Route réservée à l'admin (RoleMiddleware sur le groupe /admin).
 */
class JournalController
{
    private const PAR_PAGE = 30;

    public function __construct(private Engine $app)
    {
    }

    /** GET /admin/journal?entite=&action=&q=&page= */
    public function liste(): void
    {
        $query = $this->app->request()->query;
        $actions = Journal::actions();
        $filtres = [
            'entite' => in_array($query->entite, Journal::ENTITES, true) ? $query->entite : null,
            'action' => in_array($query->action, $actions, true) ? $query->action : null,
            'q' => mb_substr(trim((string) $query->q), 0, 100),
        ];

        $paginator = Paginator::depuisRequete(Journal::compter($filtres), self::PAR_PAGE);
        $titre = t('admin.journal.titre');
        render_page('admin/journal/liste', [
            'lignes' => Journal::lister($filtres, $paginator->parPage, $paginator->offset),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'actions' => $actions,
        ], $titre, [$titre => null]);
    }
}
