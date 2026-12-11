<?php

declare(strict_types=1);

namespace app\controllers;

use app\services\Auth;
use app\services\Stats;
use flight\Engine;

/**
 * Tableaux de bord (T-02 admin, T-03 lecteur et auteur) — Tahina.
 * GET /tableau-de-bord, réservé aux utilisateurs connectés (ConnecteMiddleware).
 */
class DashboardController
{
    public function __construct(private Engine $app)
    {
    }

    public function index(): void
    {
        $stats = new Stats($this->app->db());
        $titre = t('dashboard.titre');

        if (Auth::est('admin')) {
            $query = $this->app->request()->query;
            $periode = Stats::periode($query->du, $query->au);
            render_page('dashboard/admin', [
                'chiffres' => $stats->chiffresCles(),
                'retards' => $stats->retardsAnciens(),
                'stockBas' => $stats->stockBas(),
                'agregats' => $stats->agregats($periode['du'], $periode['au']),
                'periode' => $periode,
            ], $titre, [$titre => null]);

            return;
        }

        render_page('dashboard/utilisateur', [
            'lecteur' => $stats->lecteur((int) Auth::id()),
            'auteur' => Auth::est('auteur') ? $stats->auteur((int) Auth::id()) : null,
        ], $titre, [$titre => null]);
    }
}
