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

    /** GET /admin/journal?entite=&action=&q=&du=&au=&page= */
    public function liste(): void
    {
        $query = $this->app->request()->query;
        $actions = Journal::actions();
        $filtres = [
            'entite' => in_array($query->entite, Journal::ENTITES, true) ? $query->entite : null,
            'action' => in_array($query->action, $actions, true) ? $query->action : null,
            'q' => mb_substr(trim((string) $query->q), 0, 100),
            'du' => self::date($query->du),
            'au' => self::date($query->au),
        ];
        // Dates inversées : on les remet dans l'ordre plutôt que de n'afficher aucun résultat
        if ($filtres['du'] !== null && $filtres['au'] !== null && $filtres['du'] > $filtres['au']) {
            [$filtres['du'], $filtres['au']] = [$filtres['au'], $filtres['du']];
        }

        $paginator = Paginator::depuisRequete(Journal::compter($filtres), self::PAR_PAGE);
        $titre = t('admin.journal.titre');
        render_page('admin/journal/liste', [
            'lignes' => Journal::lister($filtres, $paginator->parPage, $paginator->offset),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'actions' => $actions,
        ], $titre, [$titre => null]);
    }

    /** Date AAAA-MM-JJ valide, sinon null (le filtre est alors ignoré). */
    private static function date(mixed $valeur): ?string
    {
        $date = is_string($valeur) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur) : false;

        return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : null;
    }
}
