<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\JetonModel;
use app\models\UtilisateurModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Mailer;
use app\services\Notifier;
use app\services\Validator;
use Flight;
use flight\Engine;

/**
 * Profil (P-01 infos, P-02 mot de passe, P-03 e-mail) et paramètres (P-04) de l'utilisateur connecté.
 * Chaque action ne touche QUE le compte connecté (Auth::id()) : aucun id ne vient du formulaire.
 */
class ProfilController
{
    private const DUREE_CHANGEMENT_EMAIL = 24 * 3600;
    private const LANGUES = ['fr', 'en'];
    private const PAR_PAGE = ['10', '20', '50'];

    private UtilisateurModel $utilisateurs;
    private JetonModel $jetons;

    public function __construct(private Engine $app)
    {
        $this->utilisateurs = new UtilisateurModel($app->db());
        $this->jetons = new JetonModel($app->db());
    }

    // GET /profil
    public function profil(): void
    {
        $titre = t('profil.titre');
        render_page('profil/index', ['utilisateur' => Auth::user()], $titre, [$titre => null]);
    }

    // POST /profil (P-01)
    public function modifierInfos(): void
    {
        // Liste blanche : un « role=admin » ou « email=… » ajouté à la main est ignoré
        $saisie = Validator::filtrer($this->app->request()->data->getData(), ['prenom', 'nom']);
        $erreurs = Validator::valider($saisie, ['prenom' => 'requis|max:100', 'nom' => 'requis|max:100'], [
            'prenom' => t('auth.champ.prenom'),
            'nom' => t('auth.champ.nom'),
        ]);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, $saisie);
            $this->app->redirect('/profil');
            return;
        }

        $this->utilisateurs->modifierInfos((int) Auth::id(), trim($saisie['prenom']), trim($saisie['nom']));
        Journal::log('modifier', 'utilisateur', (int) Auth::id(), ['champs' => ['prenom', 'nom']]);
        Flash::succes(t('profil.infos_ok'));
        $this->app->redirect('/profil');
    }

    // POST /profil/mot-de-passe (P-02)
    public function changerMotDePasse(): void
    {
        $saisie = $this->app->request()->data->getData();
        $erreurs = Validator::valider($saisie, [
            'mot_de_passe_actuel' => 'requis',
            'mot_de_passe' => 'requis|min:8|max:72|confirme',
        ], [
            'mot_de_passe_actuel' => t('profil.champ.actuel'),
            'mot_de_passe' => t('profil.champ.nouveau'),
        ]);
        // L'ancien mot de passe est OBLIGATOIRE : une session volée ne suffit pas pour changer le mot de passe
        if (!isset($erreurs['mot_de_passe_actuel']) && !$this->motDePasseActuelOk((string) $saisie['mot_de_passe_actuel'])) {
            $erreurs['mot_de_passe_actuel'] = t('profil.actuel_incorrect');
        }
        if ($erreurs !== []) {
            avec_erreurs($erreurs, []);
            $this->app->redirect('/profil#mot-de-passe');
            return;
        }

        $id = (int) Auth::id();
        $this->utilisateurs->changerMotDePasse($id, $saisie['mot_de_passe']); // session_version + 1 : autres appareils déconnectés
        Auth::connecter($this->utilisateurs->trouverParId($id));               // … mais on reste connecté ici
        Journal::log('changer_mdp', 'utilisateur', $id);
        Notifier::envoyer($id, t('auth.reinitialisation.notification'));
        Flash::succes(t('profil.mdp_ok'));
        $this->app->redirect('/profil');
    }

    // POST /profil/email (P-03) : demande ; l'adresse ne change qu'au clic sur le lien
    public function demanderChangementEmail(): void
    {
        $saisie = $this->app->request()->data->getData();
        $nouvel = trim((string) ($saisie['nouvel_email'] ?? ''));
        $erreurs = Validator::valider(['nouvel_email' => $nouvel, 'mot_de_passe_email' => $saisie['mot_de_passe_email'] ?? ''], [
            'nouvel_email' => 'requis|email|max:190|unique:utilisateur,email',
            'mot_de_passe_email' => 'requis',
        ], [
            'nouvel_email' => t('profil.champ.nouvel_email'),
            'mot_de_passe_email' => t('profil.champ.actuel'),
        ]);
        if (!isset($erreurs['mot_de_passe_email']) && !$this->motDePasseActuelOk((string) $saisie['mot_de_passe_email'])) {
            $erreurs['mot_de_passe_email'] = t('profil.actuel_incorrect');
        }
        if ($erreurs !== []) {
            avec_erreurs($erreurs, ['nouvel_email' => $nouvel]);
            $this->app->redirect('/profil#email');
            return;
        }

        $utilisateur = Auth::user();
        $jeton = $this->jetons->creer((int) $utilisateur['id'], 'changement_email', self::DUREE_CHANGEMENT_EMAIL, $nouvel);
        $lien = rtrim(Flight::get('config')['url'], '/') . '/profil/email/confirmer/' . $jeton;

        // À la NOUVELLE adresse : le lien (prouve qu'elle appartient bien à l'utilisateur)
        $envoye = Mailer::envoyer($nouvel, t('profil.email_sujet'), $this->app->view()->fetch('emails/changement_email', [
            'prenom' => $utilisateur['prenom'],
            'lien' => $lien,
            'heures' => self::DUREE_CHANGEMENT_EMAIL / 3600,
        ]));
        // À l'ANCIENNE : une information (si ce n'est pas lui, il est prévenu)
        Mailer::envoyer($utilisateur['email'], t('profil.email_info_sujet'), $this->app->view()->fetch('emails/info_changement_email', [
            'prenom' => $utilisateur['prenom'],
            'nouvel' => $nouvel,
        ]));

        $envoye ? Flash::info(t('profil.email_envoye', ['email' => $nouvel])) : Flash::erreur(t('auth.verification.echec_envoi'));
        $this->app->redirect('/profil');
    }

    // GET /profil/email/confirmer/@jeton (P-03) : clic sur le lien reçu à la nouvelle adresse
    public function confirmerChangementEmail(string $jeton): void
    {
        $ligne = $this->jetons->consommer($jeton, 'changement_email');
        $nouvel = (string) ($ligne['donnee'] ?? '');
        // Revérifié au clic : l'adresse a pu être prise par quelqu'un d'autre entre-temps
        if ($ligne === null || $this->utilisateurs->trouverParEmail($nouvel) !== null) {
            Flash::erreur(t('profil.email_lien_invalide'));
            $this->app->redirect(Auth::check() ? '/profil' : '/connexion');
            return;
        }

        $id = (int) $ligne['utilisateur_id'];
        $this->utilisateurs->changerEmail($id, $nouvel);
        Journal::log('changer_email', 'utilisateur', $id);
        Notifier::envoyer($id, t('profil.email_notification', ['email' => $nouvel]));
        Flash::succes(t('profil.email_ok', ['email' => $nouvel]));
        $this->app->redirect(Auth::check() ? '/profil' : '/connexion');
    }

    // GET /parametres (P-04)
    public function parametres(): void
    {
        $titre = t('profil.parametres_titre');
        render_page('profil/parametres', [
            'utilisateur' => Auth::user(),
            'langues' => self::LANGUES,
            'tailles' => self::PAR_PAGE,
            // message affiché par la page elle-même, donc déjà dans la NOUVELLE langue
            'enregistre' => $this->app->request()->query->enregistre === '1',
        ], $titre, [$titre => null]);
    }

    // POST /parametres (P-04)
    public function enregistrerParametres(): void
    {
        $saisie = Validator::filtrer($this->app->request()->data->getData(), ['langue', 'par_page', 'notif_email']);
        $erreurs = Validator::valider($saisie, [
            'langue' => 'requis|in:' . implode(',', self::LANGUES),
            'par_page' => 'requis|in:' . implode(',', self::PAR_PAGE),
        ], [
            'langue' => t('profil.champ.langue'),
            'par_page' => t('profil.champ.par_page'),
        ]);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, $saisie);
            $this->app->redirect('/parametres');
            return;
        }

        $this->utilisateurs->modifierParametres(
            (int) Auth::id(),
            $saisie['langue'],
            (int) $saisie['par_page'],
            ($saisie['notif_email'] ?? '') === '1' // case non cochée = champ absent
        );
        Journal::log('modifier_parametres', 'utilisateur', (int) Auth::id());
        $this->app->redirect('/parametres?enregistre=1');
    }

    private function motDePasseActuelOk(string $motDePasse): bool
    {
        return password_verify($motDePasse, (string) Auth::user()['mot_de_passe_hash']);
    }
}
