<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\LivreModel;
use app\services\Flash;
use app\services\Journal;
use app\services\Paginator;
use flight\Engine;
use Throwable;

/**
 * Corbeille des livres (S-02) : restaurer, supprimer définitivement — Tahina.
 * Routes réservées à l'admin (RoleMiddleware sur le groupe /admin).
 */
class CorbeilleController
{
    private const PAR_PAGE = 20;

    private LivreModel $livres;

    public function __construct(private Engine $app)
    {
        $this->livres = new LivreModel($app->db());
    }

    /** GET /admin/corbeille */
    public function liste(): void
    {
        $paginator = Paginator::depuisRequete($this->livres->compterCorbeille(), self::PAR_PAGE);
        $titre = t('admin.corbeille.titre');
        render_page('admin/corbeille/liste', [
            'livres' => $this->livres->corbeille($paginator->parPage, $paginator->offset),
            'paginator' => $paginator,
        ], $titre, [$titre => null]);
    }

    /** POST /admin/corbeille/@id/restaurer */
    public function restaurer(string $id): void
    {
        $livre = $this->livreDansCorbeille((int) $id);
        $this->livres->restaurer((int) $livre['id']);
        Journal::log('restaurer', 'livre', (int) $livre['id'], ['titre' => $livre['titre']]);
        Flash::succes(t('admin.corbeille.flash_restaure', ['titre' => $livre['titre']]));
        $this->app->redirect('/admin/corbeille');
    }

    /** GET /admin/corbeille/@id/supprimer : seconde confirmation avant la suppression définitive. */
    public function confirmer(string $id): void
    {
        $livre = $this->livreDansCorbeille((int) $id);
        $titre = t('admin.corbeille.definitif_titre');
        render_page('admin/corbeille/confirmer', [
            'livre' => $livre,
            'nbEmprunts' => $this->livres->nombreEmprunts((int) $livre['id']),
        ], $titre, [
            t('admin.corbeille.titre') => '/admin/corbeille',
            $titre => null,
        ]);
    }

    /** POST /admin/corbeille/@id/supprimer */
    public function supprimer(string $id): void
    {
        $livre = $this->livreDansCorbeille((int) $id);
        $db = $this->app->db();

        $db->beginTransaction();
        try {
            // Vérifié dans la transaction : un emprunt ajouté entre-temps ne peut pas être effacé
            $nbEmprunts = $this->livres->nombreEmprunts((int) $livre['id']);
            if ($nbEmprunts > 0) {
                $db->rollBack();
                Flash::erreur(t('admin.corbeille.refus_historique', ['n' => $nbEmprunts]));
                $this->app->redirect('/admin/corbeille');
                return;
            }
            $nbDemandes = $this->livres->nombreDemandes((int) $livre['id']);
            if ($nbDemandes > 0) {
                $db->rollBack();
                Flash::erreur(t('admin.corbeille.refus_demandes', ['n' => $nbDemandes]));
                $this->app->redirect('/admin/corbeille');
                return;
            }
            $this->livres->supprimerDefinitivement((int) $livre['id']);
            // Le journal n'a pas de clé étrangère vers livre : l'historique est conservé
            Journal::log('supprimer_definitivement', 'livre', (int) $livre['id'], [
                'titre' => $livre['titre'],
                'isbn' => $livre['isbn'],
            ]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        Flash::succes(t('admin.corbeille.flash_supprime', ['titre' => $livre['titre']]));
        $this->app->redirect('/admin/corbeille');
    }

    private function livreDansCorbeille(int $id): array
    {
        $livre = $this->livres->trouver($id);
        if ($livre === null || $livre['supprime_le'] === null) {
            abort(404);
        }

        return $livre;
    }
}
