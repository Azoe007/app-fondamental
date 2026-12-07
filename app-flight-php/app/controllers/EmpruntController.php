<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmpruntModel;
use app\models\LivreModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Notifier;
use app\services\Paginator;
use app\services\Policy;
use flight\Engine;
use Throwable;

/**
 * Emprunts (E-01 emprunter ; E-02 mes emprunts et E-03 gestion admin à venir).
 */
class EmpruntController
{
    /** Durée d'un emprunt (règle métier 3). */
    public const DUREE_JOURS = 14;
    /** Emprunts par page dans la liste admin. */
    private const PAR_PAGE_ADMIN = 20;
    /** Statuts acceptés dans l'URL de la liste admin. */
    private const STATUTS = ['en_cours', 'en_retard', 'rendu'];

    private EmpruntModel $emprunts;
    private LivreModel $livres;

    public function __construct(private Engine $app)
    {
        $this->emprunts = new EmpruntModel($app->db());
        $this->livres = new LivreModel($app->db());
    }

    // POST /livres/@id/emprunter (bouton de la fiche livre ; utilisateur connecté)
    public function emprunter(string $id): void
    {
        $idLivre = (int) $id;
        $idLecteur = (int) Auth::id();
        $url = '/livres/' . $idLivre;
        $db = $this->app->db();

        // Vérifier PUIS enregistrer d'un seul bloc : personne ne peut prendre le dernier exemplaire entre les deux.
        $db->beginTransaction();
        try {
            $livre = $this->livres->trouver($idLivre);
            if ($livre === null || !Policy::peutVoirLivre($livre)) {
                $db->rollBack();
                abort(404);
            }

            // Double clic, ou deuxième onglet : on n'emprunte pas deux fois le même livre
            $dejaEmprunte = $this->emprunts->compter(['utilisateur_id' => $idLecteur, 'livre_id' => $idLivre, 'statut' => 'en_cours']);
            if ($dejaEmprunte > 0) {
                $db->rollBack();
                Flash::info(t('emprunts.deja'));
                $this->app->redirect($url);
                return;
            }

            $enCours = $this->emprunts->compter(['utilisateur_id' => $idLecteur, 'statut' => 'en_cours']);
            $autorisation = Policy::peutEmprunter($livre, $enCours);
            if ($autorisation !== true) {
                $db->rollBack();
                Flash::erreur($autorisation); // la raison exacte : e-mail non vérifié, plus d'exemplaire, limite de 3…
                $this->app->redirect($url);
                return;
            }

            $maintenant = time();
            $retourPrevu = gmdate('Y-m-d H:i:s', $maintenant + self::DUREE_JOURS * 86400);
            $idEmprunt = $this->emprunts->creer($idLivre, $idLecteur, gmdate('Y-m-d H:i:s', $maintenant), $retourPrevu);
            Journal::log('emprunter', 'livre', $idLivre, ['emprunt_id' => $idEmprunt]);

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        // Prévenir l'auteur (sauf s'il emprunte son propre livre)
        if ((int) $livre['auteur_id'] !== $idLecteur) {
            Notifier::envoyer((int) $livre['auteur_id'], t('emprunts.notif_auteur', ['titre' => $livre['titre']]), $url);
        }

        Flash::succes(t('emprunts.succes', ['titre' => $livre['titre'], 'date' => date_courte($retourPrevu)]));
        $this->app->redirect($url);
    }

    // GET /mes-emprunts (E-02) : les emprunts de l'utilisateur connecté, et seulement les siens
    public function mesEmprunts(): void
    {
        $moi = ['utilisateur_id' => (int) Auth::id()];

        // En cours : au plus 3 (règle métier 2), on les affiche tous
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
        $filtres = [
            'statut' => in_array($query->statut, self::STATUTS, true) ? $query->statut : null,
            'q' => mb_substr(trim((string) $query->q), 0, 100),
        ];
        $filtresModele = array_filter($filtres, fn ($v) => $v !== null && $v !== '');

        $paginator = Paginator::depuisRequete($this->emprunts->compter($filtresModele), self::PAR_PAGE_ADMIN);
        $titre = t('emprunts.admin.titre');
        render_page('emprunts/admin_liste', [
            'emprunts' => $this->emprunts->filtrer($filtresModele, $paginator),
            'paginator' => $paginator,
            'filtres' => $filtres,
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
