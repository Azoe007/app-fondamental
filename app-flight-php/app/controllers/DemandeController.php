<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\DemandeModel;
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
 * Demandes d'emprunt (panier) — Ayman.
 *
 * Le lecteur met des livres dans sa sélection, envoie sa demande ; la bibliothèque (admin) la prépare,
 * puis remet les livres à l'accueil : à ce moment un emprunt est créé pour chaque livre.
 */
class DemandeController
{
    private const PAR_PAGE_ADMIN = 20;

    private DemandeModel $demandes;
    private LivreModel $livres;
    private EmpruntModel $emprunts;

    public function __construct(private Engine $app)
    {
        $this->demandes = new DemandeModel($app->db());
        $this->livres = new LivreModel($app->db());
        $this->emprunts = new EmpruntModel($app->db());
    }

    /**
     * Livres déjà « engagés » par le lecteur : emprunts en cours + livres mis de côté + sélection.
     * C'est ce total qui est limité à Policy::MAX_EMPRUNTS.
     */
    public static function livresEngages(int $utilisateurId): int
    {
        $db = \Flight::db();

        return (new EmpruntModel($db))->compter(['utilisateur_id' => $utilisateurId, 'statut' => 'en_cours'])
            + (new DemandeModel($db))->compterLivres($utilisateurId, [...DemandeModel::STATUTS_RESERVANT, 'panier']);
    }

    /** Demandes à traiter par la bibliothèque : nouvelles, à préparer et au comptoir. Compteur du menu admin. */
    public static function nbATraiter(): int
    {
        return (new DemandeModel(\Flight::db()))->compter(['file' => 'a_traiter']);
    }

        /** Nombre de livres dans la sélection du lecteur connecté (compteur du menu). */
    public static function nbDansPanier(): int
    {
        $id = Auth::id();

        return $id === null ? 0 : (new DemandeModel(\Flight::db()))->compterLivres($id, ['panier']);
    }

    // =========================================================================
    // Sélection (panier)
    // =========================================================================

    // GET /panier
    public function panier(): void
    {
        $moi = (int) Auth::id();
        $panier = $this->demandes->panierDe($moi);
        $lignes = $panier === null ? [] : $this->demandes->lignes((int) $panier['id']);

        $titre = t('demandes.panier.titre');
        render_page('demandes/panier', [
            'lignes' => $lignes,
            'enCours' => $this->emprunts->compter(['utilisateur_id' => $moi, 'statut' => 'en_cours']),
            'reserves' => $this->demandes->compterLivres($moi, DemandeModel::STATUTS_RESERVANT),
            'max' => Policy::MAX_EMPRUNTS,
            'emailVerifie' => (Auth::user()['email_verifie_le'] ?? null) !== null,
        ], $titre, [$titre => null]);
    }

    // POST /panier/ajouter/@id (bouton de la fiche livre)
    public function ajouter(string $id): void
    {
        $moi = (int) Auth::id();
        $livre = $this->livres->trouver((int) $id);
        if ($livre === null || !Policy::peutVoirLivre($livre)) {
            abort(404);
        }
        $url = '/livres/' . (int) $livre['id'];

        if ($this->demandes->estDansPanier($moi, (int) $livre['id'])) {
            Flash::info(t('demandes.panier.deja', ['titre' => $livre['titre']]));
            $this->app->redirect($url);
            return;
        }
        $refus = $this->refusPourLivre($livre, $moi, self::livresEngages($moi));
        if ($refus !== null) {
            Flash::erreur($refus);
            $this->app->redirect($url);
            return;
        }

        $this->demandes->ajouterLigne($this->demandes->ouvrirPanier($moi), (int) $livre['id']);
        Flash::succes(t('demandes.panier.ajoute', ['titre' => $livre['titre']]));
        $this->app->redirect($url);
    }

    // POST /panier/lignes/@id/retirer
    public function retirer(string $id): void
    {
        $panier = $this->demandes->panierDe((int) Auth::id());
        if ($panier === null || !$this->demandes->retirerLigne((int) $panier['id'], (int) $id)) {
            abort(404); // ligne d'un autre lecteur, ou déjà retirée
        }
        Flash::succes(t('demandes.panier.retire'));
        $this->app->redirect('/panier');
    }

    // POST /panier/envoyer : la sélection devient une demande transmise à la bibliothèque
    public function envoyer(): void
    {
        $moi = (int) Auth::id();
        $db = $this->app->db();

        // Tout vérifier PUIS envoyer d'un seul bloc : les exemplaires sont mis de côté au même moment
        $db->beginTransaction();
        try {
            $panier = $this->demandes->panierDe($moi);
            $lignes = $panier === null ? [] : $this->demandes->lignes((int) $panier['id']);
            if ($lignes === []) {
                $db->rollBack();
                Flash::info(t('demandes.panier.vide'));
                $this->app->redirect('/panier');
                return;
            }

            // Les livres de la sélection comptent déjà dans livresEngages : on les retire pour tester chacun
            $engages = self::livresEngages($moi) - count(array_filter($lignes, fn (array $l) => $l['livre_supprime_le'] === null));
            $refus = [];
            foreach ($lignes as $ligne) {
                $livre = $this->livres->trouver((int) $ligne['livre_id']);
                $raison = $livre === null ? t('demandes.refus.introuvable') : $this->refusPourLivre($livre, $moi, $engages);
                if ($raison !== null) {
                    $refus[] = '« ' . $ligne['titre'] . ' » : ' . $raison;
                }
                $engages++;
            }
            if ($refus !== []) {
                $db->rollBack();
                Flash::erreur(t('demandes.panier.refus', ['details' => implode(' ', $refus)]));
                $this->app->redirect('/panier');
                return;
            }

            $this->demandes->changerStatut((int) $panier['id'], 'panier', 'envoyee', $moi);
            Journal::log('envoyer', 'demande', (int) $panier['id'], ['livres' => count($lignes), 'de' => 'panier', 'vers' => 'envoyee']);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        Flash::succes(t('demandes.envoyee_ok', ['n' => (int) $panier['id']]));
        $this->app->redirect('/demandes/' . (int) $panier['id']);
    }

    // =========================================================================
    // Demandes : listes et fiche
    // =========================================================================

    // GET /mes-demandes
    public function mesDemandes(): void
    {
        $filtres = ['utilisateur_id' => (int) Auth::id()];
        $parPage = max(5, min(100, (int) (Auth::user()['par_page'] ?? 20)));
        $paginator = Paginator::depuisRequete($this->demandes->compter($filtres), $parPage);

        $titre = t('demandes.mes.titre');
        render_page('demandes/mes_demandes', [
            'demandes' => $this->demandes->filtrer($filtres, $paginator),
            'paginator' => $paginator,
        ], $titre, [$titre => null]);
    }

    // GET /admin/demandes?file=&q=&du=&au=&tri=&ordre=&page= : les files de travail de la bibliothèque
    public function listeAdmin(): void
    {
        $query = $this->app->request()->query;
        $file = in_array($query->file, DemandeModel::FILES, true) ? $query->file : 'a_traiter';
        $filtres = [
            'file' => $file,
            'q' => mb_substr(trim((string) $query->q), 0, 100),
            'du' => self::date($query->du),
            'au' => self::date($query->au),
        ];
        // Files à traiter : le plus urgent puis le plus ancien d'abord ; listes terminées : le plus récent d'abord
        $aTraiter = in_array($file, ['a_traiter', 'nouvelles', 'a_preparer', 'comptoir'], true);
        $tri = array_key_exists((string) $query->tri, DemandeModel::TRIS) ? (string) $query->tri : ($aTraiter ? 'priorite' : 'maj');
        $ordre = in_array($query->ordre, ['asc', 'desc'], true) ? $query->ordre : ($aTraiter ? 'asc' : 'desc');
        $filtresModele = array_filter($filtres, fn ($v) => $v !== null && $v !== '');

        // Nombre par onglet (mêmes filtres de recherche), pour voir d'un coup d'œil ce qui attend
        $compteurs = [];
        foreach (DemandeModel::FILES as $onglet) {
            $compteurs[$onglet] = $this->demandes->compter(['file' => $onglet] + array_diff_key($filtresModele, ['file' => 1]));
        }

        $paginator = Paginator::depuisRequete($compteurs[$file], self::PAR_PAGE_ADMIN);
        $titre = t('demandes.admin.titre');
        render_page('demandes/admin_liste', [
            'demandes' => $this->demandes->filtrer($filtresModele, $paginator, $tri, $ordre),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'compteurs' => $compteurs,
            'tri' => $tri,
            'ordre' => $ordre,
        ], $titre, [$titre => null]);
    }

    // GET /demandes/@id : la fiche (bordereau) — le lecteur pour la sienne, l'admin pour toutes
    public function fiche(string $id): void
    {
        $demande = $this->demandes->trouver((int) $id);
        // Inconnue, panier, ou demande d'un autre lecteur : 404 sans dire qu'elle existe
        if ($demande === null || $demande['statut'] === 'panier' || !Policy::peutVoirDemande($demande)) {
            abort(404);
        }

        if (Auth::est('admin') && $demande['vue_le'] === null) {
            $this->demandes->marquerVue((int) $demande['id']);
            $demande['vue_le'] = gmdate('Y-m-d H:i:s');
        }

        $titre = t('demandes.fiche.titre', ['n' => (int) $demande['id']]);
        // Retour à l'onglet d'où l'admin vient (?file=nouvelles…), sinon « À traiter »
        $file = in_array($this->app->request()->query->file, DemandeModel::FILES, true) ? $this->app->request()->query->file : null;
        $fil = Auth::est('admin') && (int) $demande['utilisateur_id'] !== Auth::id()
            ? [t('demandes.admin.titre') => '/admin/demandes' . ($file === null ? '' : '?file=' . $file), $titre => null]
            : [t('demandes.mes.titre') => '/mes-demandes', $titre => null];
        render_page('demandes/fiche', [
            'demande' => $demande,
            'lignes' => $this->demandes->lignes((int) $demande['id']),
            'historique' => $this->demandes->historique((int) $demande['id']),
            'actions' => array_values(array_filter(
                ['prete', 'retiree', 'annulee'],
                fn (string $vers) => Policy::peutChangerStatutDemande($demande, $vers)
            )),
        ], $titre, $fil);
    }

    // =========================================================================
    // Changements de statut
    // =========================================================================

    // POST /admin/demandes/@id/preparer : les livres sont posés à l'accueil
    public function preparer(string $id): void
    {
        $demande = $this->demandeOu404($id);
        if (!Policy::peutChangerStatutDemande($demande, 'prete')) {
            $this->refusStatut($demande);
            return;
        }
        $this->demandes->marquerVue((int) $demande['id']);
        if ($this->demandes->changerStatut((int) $demande['id'], $demande['statut'], 'prete', Auth::id())) {
            Journal::log('preparer', 'demande', (int) $demande['id'], ['de' => $demande['statut'], 'vers' => 'prete']);
            Notifier::envoyer((int) $demande['utilisateur_id'], t('demandes.notif.prete', ['n' => (int) $demande['id']]), '/demandes/' . (int) $demande['id']);
            Flash::succes(t('demandes.prete_ok', ['n' => (int) $demande['id']]));
        } else {
            Flash::info(t('demandes.deja_change'));
        }
        $this->app->redirect($this->retour($demande));
    }

    // POST /admin/demandes/@id/remettre : les livres sont remis au lecteur → un emprunt par livre
    public function remettre(string $id): void
    {
        $demande = $this->demandeOu404($id);
        if (!Policy::peutChangerStatutDemande($demande, 'retiree')) {
            $this->refusStatut($demande);
            return;
        }

        $db = $this->app->db();
        $maintenant = time();
        $retourPrevu = gmdate('Y-m-d H:i:s', $maintenant + EmpruntController::DUREE_JOURS * 86400);
        $lignes = $this->demandes->lignes((int) $demande['id']);

        $db->beginTransaction();
        try {
            // Le statut change d'abord : si quelqu'un a déjà remis ou annulé la demande, on s'arrête là
            if (!$this->demandes->changerStatut((int) $demande['id'], $demande['statut'], 'retiree', Auth::id())) {
                $db->rollBack();
                Flash::info(t('demandes.deja_change'));
                $this->app->redirect('/demandes/' . (int) $demande['id']);
                return;
            }
            foreach ($lignes as $ligne) {
                $idEmprunt = $this->emprunts->creer((int) $ligne['livre_id'], (int) $demande['utilisateur_id'], gmdate('Y-m-d H:i:s', $maintenant), $retourPrevu);
                $this->demandes->lierEmprunt((int) $ligne['id'], $idEmprunt);
                // Comme avant le panier : l'historique du livre montre l'emprunt
                Journal::log('emprunter', 'livre', (int) $ligne['livre_id'], ['emprunt_id' => $idEmprunt, 'demande_id' => (int) $demande['id']]);
            }
            Journal::log('remettre', 'demande', (int) $demande['id'], ['livres' => count($lignes), 'de' => $demande['statut'], 'vers' => 'retiree']);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        Notifier::envoyer((int) $demande['utilisateur_id'], t('demandes.notif.retiree', ['n' => (int) $demande['id'], 'date' => date_courte($retourPrevu)]), '/mes-emprunts');
        foreach ($lignes as $ligne) {
            if ((int) $ligne['auteur_id'] !== (int) $demande['utilisateur_id']) {
                Notifier::envoyer((int) $ligne['auteur_id'], t('emprunts.notif_auteur', ['titre' => $ligne['titre']]), '/livres/' . (int) $ligne['livre_id']);
            }
        }
        Flash::succes(t('demandes.retiree_ok', ['n' => (int) $demande['id'], 'date' => date_courte($retourPrevu)]));
        $this->app->redirect($this->retour($demande));
    }

    // POST /demandes/@id/annuler : le lecteur (la sienne) ou l'admin ; motif facultatif
    public function annuler(string $id): void
    {
        $demande = $this->demandeOu404($id);
        if (!Policy::peutChangerStatutDemande($demande, 'annulee')) {
            $this->refusStatut($demande);
            return;
        }
        $motif = mb_substr(trim((string) $this->app->request()->data->motif), 0, 200);
        $motif = $motif === '' ? null : $motif;

        if ($this->demandes->changerStatut((int) $demande['id'], $demande['statut'], 'annulee', Auth::id(), $motif)) {
            Journal::log('annuler', 'demande', (int) $demande['id'], ['de' => $demande['statut'], 'vers' => 'annulee']);
            if ((int) $demande['utilisateur_id'] !== Auth::id()) {
                Notifier::envoyer((int) $demande['utilisateur_id'], t('demandes.notif.annulee', ['n' => (int) $demande['id']]), '/demandes/' . (int) $demande['id']);
            }
            Flash::succes(t('demandes.annulee_ok', ['n' => (int) $demande['id']]));
        } else {
            Flash::info(t('demandes.deja_change'));
        }
        $this->app->redirect('/demandes/' . (int) $demande['id']);
    }

    // =========================================================================

    /**
     * Pourquoi ce lecteur ne peut pas ajouter ce livre à sa sélection (null = il peut).
     * Utilisé aussi par la fiche livre : le bouton n'est proposé que si l'ajout sera accepté.
     */
    public static function refusPour(array $livre, int $moi): ?string
    {
        return (new self(\Flight::app()))->refusPourLivre($livre, $moi, self::livresEngages($moi));
    }

    /** Pourquoi ce lecteur ne peut pas ajouter / demander ce livre (null = il peut). */
    private function refusPourLivre(array $livre, int $moi, int $engages): ?string
    {
        if ($livre['supprime_le'] !== null) {
            return t('demandes.refus.plus_au_catalogue');
        }
        if ($this->emprunts->compter(['utilisateur_id' => $moi, 'livre_id' => (int) $livre['id'], 'statut' => 'en_cours']) > 0) {
            return t('demandes.refus.deja_emprunte');
        }
        if ($this->demandes->estReservePar($moi, (int) $livre['id'])) {
            return t('demandes.refus.deja_demande');
        }
        $autorisation = Policy::peutEmprunter($livre, $engages);

        return $autorisation === true ? null : $autorisation;
    }

    /** La demande, ou 404 (inconnue, panier, ou demande d'un autre lecteur pour un non-admin). */
    private function demandeOu404(string $id): array
    {
        $demande = $this->demandes->trouver((int) $id);
        if ($demande === null || $demande['statut'] === 'panier' || !Policy::peutVoirDemande($demande)) {
            abort(404);
        }

        return $demande;
    }

    /** Action impossible depuis ce statut (ou pour ce rôle) : 403 pour un rôle interdit, message sinon. */
    private function refusStatut(array $demande): void
    {
        if (!Auth::est('admin') && (int) $demande['utilisateur_id'] !== Auth::id()) {
            abort(403);
        }
        Flash::erreur(t('demandes.transition_refusee', ['statut' => t('demandes.statut.' . $demande['statut'])]));
        $this->app->redirect('/demandes/' . (int) $demande['id']);
    }

    /**
     * Après une action lancée depuis la liste admin (champ caché « retour ») : on revient à la liste avec ses filtres.
     * Seulement vers /admin/demandes (jamais une adresse externe) ; sinon, la fiche de la demande.
     */
    private function retour(array $demande): string
    {
        $retour = (string) ($this->app->request()->data->retour ?? '');
        if ($retour === '/admin/demandes' || str_starts_with($retour, '/admin/demandes?')) {
            return $retour;
        }

        return '/demandes/' . (int) $demande['id'];
    }

        /** Date AAAA-MM-JJ valide, sinon null. */
    private static function date(mixed $valeur): ?string
    {
        $date = is_string($valeur) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur) : false;

        return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : null;
    }
}
