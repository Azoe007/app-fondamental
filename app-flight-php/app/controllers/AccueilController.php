<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\LivreModel;
use flight\Engine;

/**
 * Page d'accueil (N-01) : présentation, recherche rapide, derniers livres — Tahina.
 */
class AccueilController
{
    private const NB_DERNIERS = 6;

    public function __construct(private Engine $app)
    {
    }

    /** GET / */
    public function index(): void
    {
        $livres = new LivreModel($this->app->db());

        // Pas de fil d'Ariane sur l'accueil : c'est la racine
        render_page('accueil/index', [
            'derniers' => $livres->derniers(self::NB_DERNIERS),
        ], t('commun.accueil.titre'));
    }
}
