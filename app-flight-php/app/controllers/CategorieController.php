<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\CategorieModel;
use app\services\Flash;
use app\services\Journal;
use app\services\Validator;
use flight\Engine;

/**
 * Catégories (C-01) : liste, ajout, renommage, suppression. Routes réservées à l'admin.
 */
class CategorieController
{
    private CategorieModel $categories;

    public function __construct(private Engine $app)
    {
        $this->categories = new CategorieModel($app->db());
    }

    // GET /admin/categories
    public function liste(): void
    {
        $titre = t('categories.titre');
        render_page('categories/liste', ['categories' => $this->categories->toutes()], $titre, [$titre => null]);
    }

    // POST /admin/categories
    public function creer(): void
    {
        $nom = $this->nomSaisi();
        $erreurs = $this->valider($nom, null);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, ['nom' => $nom]);
            $this->app->redirect('/admin/categories');
            return;
        }

        $id = $this->categories->creer($nom);
        Journal::log('creer', 'categorie', $id, ['nom' => $nom]);
        Flash::succes(t('categories.flash_creee', ['nom' => $nom]));
        $this->app->redirect('/admin/categories');
    }

    // GET /admin/categories/@id/modifier
    public function modifier(string $id): void
    {
        $categorie = $this->trouver((int) $id);
        $titre = t('categories.modifier_titre');
        render_page('categories/modifier', ['categorie' => $categorie], $titre, [
            t('categories.titre') => '/admin/categories',
            $titre => null,
        ]);
    }

    // POST /admin/categories/@id
    public function renommer(string $id): void
    {
        $categorie = $this->trouver((int) $id);
        $nom = $this->nomSaisi();
        $erreurs = $this->valider($nom, (int) $categorie['id']);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, ['nom' => $nom]);
            $this->app->redirect('/admin/categories/' . $categorie['id'] . '/modifier');
            return;
        }

        if ($nom !== $categorie['nom']) {
            $this->categories->renommer((int) $categorie['id'], $nom);
            Journal::log('modifier', 'categorie', (int) $categorie['id'], ['avant' => $categorie['nom'], 'apres' => $nom]);
        }
        Flash::succes(t('categories.flash_renommee', ['nom' => $nom]));
        $this->app->redirect('/admin/categories');
    }

    // GET /admin/categories/@id/supprimer : confirmation (ou explication du refus)
    public function confirmerSuppression(string $id): void
    {
        $categorie = $this->trouver((int) $id);
        $titre = t('categories.supprimer_titre');
        render_page('categories/supprimer', ['categorie' => $categorie], $titre, [
            t('categories.titre') => '/admin/categories',
            $titre => null,
        ]);
    }

    // POST /admin/categories/@id/supprimer
    public function supprimer(string $id): void
    {
        $categorie = $this->trouver((int) $id);

        // Refus si des livres y sont rattachés : pas de livre orphelin (piège du cours)
        if (!$this->categories->supprimerSiVide((int) $categorie['id'])) {
            Flash::erreur(t('categories.refus_livres', ['nom' => $categorie['nom'], 'n' => $categorie['nb_livres']]));
            $this->app->redirect('/admin/categories');
            return;
        }

        Journal::log('supprimer', 'categorie', (int) $categorie['id'], ['nom' => $categorie['nom']]);
        Flash::succes(t('categories.flash_supprimee', ['nom' => $categorie['nom']]));
        $this->app->redirect('/admin/categories');
    }

    private function nomSaisi(): string
    {
        return trim((string) ($this->app->request()->data->nom ?? ''));
    }

    private function valider(string $nom, ?int $idIgnore): array
    {
        return Validator::valider(['nom' => $nom], [
            'nom' => 'requis|max:60|unique:categorie,nom' . ($idIgnore === null ? '' : ',' . $idIgnore),
        ], ['nom' => t('categories.champ_nom')]);
    }

    private function trouver(int $id): array
    {
        $categorie = $this->categories->trouver($id);
        if ($categorie === null) {
            abort(404);
        }

        return $categorie;
    }
}
