<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\DemandeModel;
use app\models\LivreModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Paginator;
use app\services\Policy;
use app\services\Validator;
use flight\Engine;

/**
 * Catalogue (L-01, L-02), fiche (D-01), formulaire (F-01) et suppression (S-01) des livres — Tahina.
 */
class LivreController
{
    /** Clé de session : paramètres du dernier catalogue affiché (lien « Retour à la liste »). */
    private const SESSION_RETOUR = 'catalogue_retour';
    /** Clé de session : dernier livre mis à la corbeille par cet utilisateur (bouton « Annuler »). */
    private const SESSION_ANNULATION = 'suppression_annulable';
    /** Clé de session : empreinte du dernier livre créé, pour ignorer un second envoi identique (double clic). */
    private const SESSION_DERNIERE_CREATION = 'derniere_creation_livre';
    /** Pendant ce délai (secondes), un envoi identique au précédent n'est pas recréé. */
    private const DELAI_DOUBLE_ENVOI = 30;

    private LivreModel $livres;

    public function __construct(private Engine $app)
    {
        $this->livres = new LivreModel($app->db());
    }

    // =========================================================================
    // Catalogue
    // =========================================================================

    /** GET /livres?q=&categorie=&auteur=&dispo=(1 disponibles | 0 épuisés)&statut=&tri=&ordre=&page= */
    public function catalogue(): void
    {
        $donnees = $this->resultats();

        // On garde l'état de la liste pour le lien « Retour à la liste » de la fiche
        $this->app->session()->set(self::SESSION_RETOUR, $this->app->request()->query->getData());

        $titre = t('livres.catalogue.titre');
        render_page('livres/liste', $donnees + [
            'categories' => $this->livres->categories(),
            'annulation' => $this->suppressionAnnulable(),
        ], $titre, [$titre => null]);
    }

    /** GET /livres/recherche?… : même liste, mais seulement le fragment HTML des résultats (L-02). */
    public function recherche(): void
    {
        $donnees = $this->resultats();
        $this->app->session()->set(self::SESSION_RETOUR, $this->app->request()->query->getData());

        $this->app->response()->header('Cache-Control', 'no-store');
        $this->app->render('livres/_resultats', $donnees);
    }

    /**
     * Lit les filtres de l'URL et charge la page de résultats (partagé par catalogue() et recherche()).
     */
    private function resultats(): array
    {
        $filtres = $this->filtresDepuisRequete();
        $query = $this->app->request()->query;
        $tri = array_key_exists((string) $query->tri, LivreModel::TRIS) ? (string) $query->tri : 'titre';
        $ordre = $query->ordre === 'desc' ? 'desc' : 'asc';

        $total = $this->livres->compter($filtres);
        $paginator = Paginator::depuisRequete($total, $this->parPage());
        $livres = $this->livres->filtrer($filtres, $tri, $ordre, $paginator->parPage, $paginator->offset);

        return [
            'livres' => $livres,
            'paginator' => $paginator,
            'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre,
        ];
    }

    private function filtresDepuisRequete(): array
    {
        $query = $this->app->request()->query;
        $entier = fn ($valeur) => filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        $filtres = [
            'q' => mb_substr(trim((string) $query->q), 0, 100),
            'categorie' => $entier($query->categorie),
            'auteur' => $entier($query->auteur),
            'dispo' => $query->dispo === '1',
            'epuise' => $query->dispo === '0', // aucun exemplaire sur l'étagère (alerte du tableau de bord)
            'lecteur' => ['role' => Auth::role(), 'id' => Auth::id()],
        ];
        // Le filtre de statut n'a de sens que pour ceux qui voient des brouillons
        if (Auth::est('auteur', 'admin') && in_array($query->statut, ['publie', 'brouillon'], true)) {
            $filtres['statut'] = $query->statut;
        }

        return $filtres;
    }

    /** Taille de page : préférence de l'utilisateur (paramètres, P-04), 20 par défaut. */
    private function parPage(): int
    {
        $parPage = (int) (Auth::user()['par_page'] ?? 20);

        return max(5, min(100, $parPage));
    }

    // =========================================================================
    // Fiche
    // =========================================================================

    /** GET /livres/@id */
    public function fiche(string $id): void
    {
        $livre = $this->livres->trouver((int) $id);
        // Inconnu, supprimé (sauf admin) ou brouillon d'un autre : 404, sans dire que le livre existe
        if ($livre === null || !Policy::peutVoirLivre($livre)) {
            abort(404);
        }

        $estAdmin = Auth::est('admin');
        $voitHistorique = $estAdmin || (int) $livre['auteur_id'] === Auth::id();
        $historique = $voitHistorique ? Journal::pour('livre', (int) $livre['id']) : [];
        if (!$estAdmin) {
            // L'auteur voit l'activité sur son livre, mais pas qui a emprunté (donnée personnelle)
            foreach ($historique as &$ligne) {
                if ($ligne['action'] === 'emprunter' || $ligne['action'] === 'rendre') {
                    $ligne['utilisateur'] = null;
                }
            }
            unset($ligne);
        }

        // Mêmes vérifications que l'ajout à la sélection (déjà emprunté, déjà demandé, limite, e-mail…) :
        // le bouton n'est proposé que si l'ajout sera accepté, sinon on affiche la raison
        $dansPanier = Auth::check() && (new DemandeModel($this->app->db()))->estDansPanier((int) Auth::id(), (int) $livre['id']);
        $peutEmprunter = Auth::check()
            ? (DemandeController::refusPour($livre, (int) Auth::id()) ?? true)
            : Policy::peutEmprunter($livre, 0);

        render_page('livres/fiche', [
            'livre' => $livre,
            'historique' => $historique,
            'voitHistorique' => $voitHistorique,
            'peutEmprunter' => $peutEmprunter,
            'dansPanier' => $dansPanier,
            'urlRetour' => $this->urlRetourListe(),
        ], $livre['titre'], [
            t('livres.catalogue.titre') => $this->urlRetourListe(),
            $livre['titre'] => null,
        ]);
    }

    /** Catalogue avec les filtres, le tri et la page d'origine. */
    private function urlRetourListe(): string
    {
        $parametres = $this->app->session()->get(self::SESSION_RETOUR, []);
        $parametres = is_array($parametres) ? array_filter($parametres, fn ($v) => is_string($v) && $v !== '') : [];
        $requete = http_build_query($parametres);

        return '/livres' . ($requete === '' ? '' : '?' . $requete);
    }

    // =========================================================================
    // Formulaire : création et modification
    // =========================================================================

    /** GET /livres/nouveau */
    public function nouveau(): void
    {
        $titre = t('livres.form.titre_creer');
        $this->afficherFormulaire(null, [
            'nb_exemplaires' => '1',
            'statut' => 'brouillon',
            'auteur_id' => (string) Auth::id(),
        ], $titre, [t('livres.catalogue.titre') => $this->urlRetourListe(), $titre => null]);
    }

    /** POST /livres */
    public function creer(): void
    {
        $saisie = $this->saisie();
        $erreurs = $this->valider($saisie, null);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, $saisie);
            $this->app->redirect('/livres/nouveau');
            return;
        }

        $donnees = $this->donneesAEnregistrer($saisie);

        // Double envoi (double clic, JavaScript désactivé, renvoi du navigateur) : même saisie juste après
        // une création → on ne recrée pas le livre, on renvoie vers celui déjà créé.
        $session = $this->app->session();
        $empreinte = hash('sha256', json_encode($donnees, JSON_THROW_ON_ERROR));
        $derniere = $session->get(self::SESSION_DERNIERE_CREATION);
        if (is_array($derniere) && $derniere['empreinte'] === $empreinte
            && time() - $derniere['le'] < self::DELAI_DOUBLE_ENVOI
            && $this->livres->trouver((int) $derniere['id']) !== null) {
            Flash::info(t('livres.flash.deja_cree', ['titre' => $donnees['titre']]));
            $this->app->redirect('/livres/' . (int) $derniere['id']);
            return;
        }

        $id = $this->livres->creer($donnees);
        $session->set(self::SESSION_DERNIERE_CREATION, ['empreinte' => $empreinte, 'id' => $id, 'le' => time()]);
        Journal::log('creer', 'livre', $id, ['titre' => $donnees['titre'], 'statut' => $donnees['statut']]);
        Flash::succes(t('livres.flash.cree', ['titre' => $donnees['titre']]));
        $this->app->redirect('/livres/' . $id);
    }

    /** GET /livres/@id/modifier */
    public function modifier(string $id): void
    {
        $livre = $this->livreModifiable((int) $id);
        $titre = t('livres.form.titre_modifier');
        $this->afficherFormulaire($livre, $livre, $titre, [
            t('livres.catalogue.titre') => $this->urlRetourListe(),
            $livre['titre'] => '/livres/' . $livre['id'],
            $titre => null,
        ]);
    }

    /** POST /livres/@id */
    public function enregistrer(string $id): void
    {
        $livre = $this->livreModifiable((int) $id);
        $saisie = $this->saisie();
        $erreurs = $this->valider($saisie, $livre);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, $saisie);
            $this->app->redirect('/livres/' . $livre['id'] . '/modifier');
            return;
        }

        $donnees = $this->donneesAEnregistrer($saisie, $livre);
        $modifies = [];
        foreach (LivreModel::CHAMPS as $champ) {
            if ((string) ($livre[$champ] ?? '') !== (string) ($donnees[$champ] ?? '')) {
                $modifies[] = $champ;
            }
        }

        if ($modifies === []) {
            Flash::info(t('livres.flash.aucune_modification'));
        } else {
            $this->livres->modifier((int) $livre['id'], $donnees);
            Journal::log('modifier', 'livre', (int) $livre['id'], ['champs' => $modifies]);
            Flash::succes(t('livres.flash.modifie', ['titre' => $donnees['titre']]));
        }
        $this->app->redirect('/livres/' . $livre['id']);
    }

    /**
     * Livre existant, non supprimé, que l'utilisateur a le droit de modifier (sinon 404 / 403).
     */
    private function livreModifiable(int $id): array
    {
        $livre = $this->livres->trouver($id);
        if ($livre === null || $livre['supprime_le'] !== null) {
            abort(404);
        }
        if (!Policy::peutModifierLivre($livre)) {
            abort(403);
        }

        return $livre;
    }

    private function afficherFormulaire(?array $livre, array $valeurs, string $titre, array $filAriane): void
    {
        render_page('livres/formulaire', [
            'livre' => $livre,
            'valeurs' => $valeurs,
            'categories' => $this->livres->categories(),
            'auteurs' => Auth::est('admin') ? $this->livres->auteursPossibles() : [],
            'urlAnnuler' => $livre === null ? $this->urlRetourListe() : '/livres/' . $livre['id'],
        ], $titre, $filAriane);
    }

    /** Champs autorisés seulement (un auteur ne peut pas glisser un autre auteur_id, etc.). */
    private function saisie(): array
    {
        $champs = LivreModel::CHAMPS;
        if (!Auth::est('admin')) {
            $champs = array_diff($champs, ['auteur_id']);
        }
        $saisie = Validator::filtrer($this->app->request()->data->getData(), $champs);
        foreach ($saisie as $champ => $valeur) {
            $saisie[$champ] = is_string($valeur) ? trim($valeur) : '';
        }
        // ISBN stocké sans tirets ni espaces (voir init.sql)
        if (isset($saisie['isbn'])) {
            $saisie['isbn'] = strtoupper(str_replace(['-', ' '], '', $saisie['isbn']));
        }

        return $saisie;
    }

    private function valider(array $saisie, ?array $livre): array
    {
        $anneeCourante = (int) gmdate('Y');
        $unique = 'unique:livre,isbn' . ($livre === null ? '' : ',' . $livre['id']);
        $regles = [
            'titre' => 'requis|max:200',
            'isbn' => 'isbn|' . $unique,
            'resume' => 'max:5000',
            'annee' => 'entier|entre:0,' . $anneeCourante,
            'nb_exemplaires' => 'requis|entier|entre:1,999',
            'categorie_id' => 'requis|entier|existe:categorie,id',
            'statut' => 'requis|in:brouillon,publie',
        ];
        if (Auth::est('admin')) {
            $regles['auteur_id'] = 'requis|entier';
        }
        $erreurs = Validator::valider($saisie, $regles, [
            'titre' => t('livres.champ.titre'),
            'isbn' => t('livres.champ.isbn'),
            'resume' => t('livres.champ.resume'),
            'annee' => t('livres.champ.annee'),
            'nb_exemplaires' => t('livres.champ.nb_exemplaires'),
            'categorie_id' => t('livres.champ.categorie'),
            'statut' => t('livres.champ.statut'),
            'auteur_id' => t('livres.champ.auteur'),
        ]);

        if (!isset($erreurs['auteur_id']) && Auth::est('admin') && !$this->livres->estAuteurPossible((int) $saisie['auteur_id'])) {
            $erreurs['auteur_id'] = t('livres.erreur.auteur_invalide');
        }
        // On ne peut pas descendre sous le nombre d'exemplaires actuellement empruntés
        if ($livre !== null && !isset($erreurs['nb_exemplaires']) && (int) $saisie['nb_exemplaires'] < (int) $livre['en_cours']) {
            $erreurs['nb_exemplaires'] = t('livres.erreur.exemplaires_empruntes', ['n' => $livre['en_cours']]);
        }

        return $erreurs;
    }

    private function donneesAEnregistrer(array $saisie, ?array $livre = null): array
    {
        return [
            'titre' => $saisie['titre'],
            'isbn' => ($saisie['isbn'] ?? '') === '' ? null : $saisie['isbn'],
            'resume' => ($saisie['resume'] ?? '') === '' ? null : $saisie['resume'],
            'annee' => ($saisie['annee'] ?? '') === '' ? null : (int) $saisie['annee'],
            'nb_exemplaires' => (int) $saisie['nb_exemplaires'],
            'categorie_id' => (int) $saisie['categorie_id'],
            // Auteur : forcé à soi pour un auteur ; choisi par l'admin
            'auteur_id' => Auth::est('admin')
                ? (int) $saisie['auteur_id']
                : (int) ($livre['auteur_id'] ?? Auth::id()),
            'statut' => $saisie['statut'],
        ];
    }

    // =========================================================================
    // Suppression (mise à la corbeille)
    // =========================================================================

    /** GET /livres/@id/supprimer : page de confirmation (aucune suppression en GET). */
    public function confirmerSuppression(string $id): void
    {
        $livre = $this->livreSupprimable((int) $id);
        $titre = t('livres.suppression.titre');
        render_page('livres/supprimer', ['livre' => $livre], $titre, [
            t('livres.catalogue.titre') => $this->urlRetourListe(),
            $livre['titre'] => '/livres/' . $livre['id'],
            $titre => null,
        ]);
    }

    /** POST /livres/@id/supprimer */
    public function supprimer(string $id): void
    {
        $livre = $this->livreSupprimable((int) $id);
        if ((int) $livre['en_cours'] > 0) {
            Flash::erreur(t('livres.suppression.refus_emprunts', ['n' => $livre['en_cours']]));
            $this->app->redirect('/livres/' . $livre['id']);
            return;
        }

        $this->livres->mettreALaCorbeille((int) $livre['id']);
        Journal::log('supprimer', 'livre', (int) $livre['id'], ['titre' => $livre['titre']]);
        $this->app->session()->set(self::SESSION_ANNULATION, ['id' => (int) $livre['id'], 'affiche' => false]);
        Flash::succes(t('livres.flash.supprime', ['titre' => $livre['titre']]));
        $this->app->redirect($this->urlRetourListe());
    }

    /** POST /livres/@id/annuler-suppression : « Annuler » juste après une suppression. */
    public function annulerSuppression(string $id): void
    {
        $session = $this->app->session();
        $livre = $this->livres->trouver((int) $id);
        $annulation = $session->get(self::SESSION_ANNULATION);
        if ($livre === null || $livre['supprime_le'] === null || !is_array($annulation) || $annulation['id'] !== (int) $id) {
            abort(404);
        }
        if (!Policy::peutSupprimerLivre($livre)) {
            abort(403);
        }

        $this->livres->restaurer((int) $livre['id']);
        $session->delete(self::SESSION_ANNULATION);
        Journal::log('restaurer', 'livre', (int) $livre['id'], ['titre' => $livre['titre'], 'annulation' => true]);
        Flash::succes(t('livres.flash.restaure', ['titre' => $livre['titre']]));
        $this->app->redirect('/livres/' . $livre['id']);
    }

    /**
     * Livre que l'on vient de supprimer et que l'on peut encore remettre (affiché une seule fois).
     */
    private function suppressionAnnulable(): ?array
    {
        $session = $this->app->session();
        $annulation = $session->get(self::SESSION_ANNULATION);
        if (!is_array($annulation)) {
            return null;
        }
        // Déjà proposé une fois : on n'insiste pas (la corbeille reste disponible pour l'admin)
        if ($annulation['affiche']) {
            $session->delete(self::SESSION_ANNULATION);
            return null;
        }
        $livre = $this->livres->trouver((int) $annulation['id']);
        if ($livre === null || $livre['supprime_le'] === null) {
            $session->delete(self::SESSION_ANNULATION);
            return null;
        }
        $session->set(self::SESSION_ANNULATION, ['id' => (int) $livre['id'], 'affiche' => true]);

        return $livre;
    }

    private function livreSupprimable(int $id): array
    {
        $livre = $this->livres->trouver($id);
        if ($livre === null || $livre['supprime_le'] !== null) {
            abort(404);
        }
        if (!Policy::peutSupprimerLivre($livre)) {
            abort(403);
        }

        return $livre;
    }
}
