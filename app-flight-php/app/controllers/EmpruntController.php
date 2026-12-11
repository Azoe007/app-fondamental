<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmpruntModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Paginator;
use flight\Engine;

/**
 * Emprunts : mes emprunts (E-02) et gestion admin (E-03).
 * Un emprunt est créé quand la bibliothèque remet les livres d'une demande (DemandeController::remettre).
 */
class EmpruntController
{
    /** Durée d'un emprunt (règle métier 3). */
    public const DUREE_JOURS = 14;
    /** Emprunts par page dans la liste admin. */
    private const PAR_PAGE_ADMIN = 20;
    /** Onglets de la liste admin : pas encore rendus (par défaut), en retard, rendus, tous. */
    private const ONGLETS = ['en_cours', 'en_retard', 'rendu', 'tous'];

    private EmpruntModel $emprunts;

    public function __construct(private Engine $app)
    {
        $this->emprunts = new EmpruntModel($app->db());
    }

    // GET /mes-emprunts (E-02) : les emprunts de l'utilisateur connecté, et seulement les siens
    public function mesEmprunts(): void
    {
        $moi = ['utilisateur_id' => (int) Auth::id()];

        // En cours : au plus 5 (règle métier 2), on les affiche tous
        $nbEnCours = $this->emprunts->compter($moi + ['statut' => 'en_cours']);
        $enCours = $this->emprunts->filtrer($moi + ['statut' => 'en_cours'], new Paginator($nbEnCours, max(1, $nbEnCours), 1));

        // Historique : paginé
        $parPage = max(5, min(100, (int) (Auth::user()['par_page'] ?? 20)));
        $paginator = Paginator::depuisRequete($this->emprunts->compter($moi + ['statut' => 'rendu']), $parPage);
        $historique = $this->emprunts->filtrer($moi + ['statut' => 'rendu'], $paginator);

        $titre = t('emprunts.mes.titre');
        render_page('emprunts/mes_emprunts', [
            'enCours' => $enCours,
            'historique' => $historique,
            'paginator' => $paginator,
        ], $titre, [$titre => null]);
    }

    // GET /admin/emprunts?statut=&q=&page= (E-03) : tous les emprunts, pour le bibliothécaire
    public function listeAdmin(): void
    {
        $query = $this->app->request()->query;
        $onglet = in_array($query->statut, self::ONGLETS, true) ? $query->statut : 'en_cours';
        $filtres = [
            'statut' => $onglet === 'tous' ? null : $onglet,
            'q' => mb_substr(trim((string) $query->q), 0, 100),
        ];
        $filtresModele = array_filter($filtres, fn ($v) => $v !== null && $v !== '');

        // Nombre par onglet (avec la même recherche) : on voit d'un coup d'œil combien sont en retard
        $recherche = array_diff_key($filtresModele, ['statut' => 1]);
        $compteurs = [];
        foreach (self::ONGLETS as $cle) {
            $compteurs[$cle] = $this->emprunts->compter($recherche + ($cle === 'tous' ? [] : ['statut' => $cle]));
        }

        $paginator = Paginator::depuisRequete($compteurs[$onglet], self::PAR_PAGE_ADMIN);
        $titre = t('emprunts.admin.titre');
        render_page('emprunts/admin_liste', [
            'emprunts' => $this->emprunts->filtrer($filtresModele, $paginator),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'onglet' => $onglet,
            'compteurs' => $compteurs,
            'urlCourante' => url_avec([]),
        ], $titre, [$titre => null]);
    }

    // POST /admin/emprunts/@id/retour (E-03) : le livre est revenu à la bibliothèque
    public function rendre(string $id): void
    {
        $emprunt = $this->emprunts->trouver((int) $id);
        if ($emprunt === null) {
            abort(404);
        }

        if ($this->emprunts->marquerRendu((int) $emprunt['id'])) {
            Journal::log('rendre', 'livre', (int) $emprunt['livre_id'], ['emprunt_id' => (int) $emprunt['id']]);
            Flash::succes(t('emprunts.admin.rendu', ['titre' => $emprunt['livre_titre'], 'nom' => $emprunt['emprunteur']]));
        } else {
            Flash::info(t('emprunts.admin.deja_rendu'));
        }

        $this->app->redirect($this->retourListe());
    }

    /**
     * Retour à la liste admin avec les mêmes filtres (champ caché « retour »), seulement vers /admin/emprunts.
     */
    private function retourListe(): string
    {
        $retour = (string) ($this->app->request()->data->retour ?? '');

        return str_starts_with($retour, '/admin/emprunts') ? $retour : '/admin/emprunts';
    }
}
