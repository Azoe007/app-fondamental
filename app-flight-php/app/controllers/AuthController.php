<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\JetonModel;
use app\models\TentativeConnexionModel;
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
 * Inscription (A-01), connexion et déconnexion (A-02).
 */
class AuthController
{
    private UtilisateurModel $utilisateurs;
    private TentativeConnexionModel $tentatives;
    private JetonModel $jetons;

    /** Validité du lien de vérification d'e-mail : 24 h. */
    private const DUREE_VERIFICATION = 24 * 3600;
    /** Au plus 3 liens de vérification par quart d'heure (contre l'envoi massif d'e-mails). */
    private const MAX_RENVOIS = 3;
    /** Validité du lien « mot de passe oublié » : 1 h. */
    private const DUREE_REINITIALISATION = 3600;

    public function __construct(private Engine $app)
    {
        $this->utilisateurs = new UtilisateurModel($app->db());
        $this->tentatives = new TentativeConnexionModel($app->db());
        $this->jetons = new JetonModel($app->db());
    }

    // GET /inscription
    public function formulaireInscription(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        render_page('auth/inscription', [], t('auth.inscription.titre'), [t('auth.inscription.titre') => null]);
    }

    // POST /inscription
    public function inscrire(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        $saisie = $this->app->request()->data->getData();
        $erreurs = Validator::valider($saisie, [
            'prenom' => 'requis|max:100',
            'nom' => 'requis|max:100',
            // pas de règle « unique » : dire « adresse déjà utilisée » révélerait qu'un compte existe (voir plus bas)
            'email' => 'requis|email|max:190',
            'mot_de_passe' => 'requis|min:8|max:72|confirme',
        ], [
            'prenom' => t('auth.champ.prenom'),
            'nom' => t('auth.champ.nom'),
            'email' => t('auth.champ.email'),
            'mot_de_passe' => t('auth.champ.mot_de_passe'),
        ]);

        if ($erreurs !== []) {
            avec_erreurs($erreurs, $saisie);
            Flash::erreur(t('auth.inscription.erreurs'));
            $this->app->redirect('/inscription');
            return;
        }

        $donnees = Validator::filtrer($saisie, ['prenom', 'nom', 'email']);
        $prenom = trim($donnees['prenom']);
        $email = trim($donnees['email']);

        // Adresse déjà inscrite : même réponse qu'une inscription réussie (on ne révèle pas que le compte existe).
        // Le titulaire de l'adresse est prévenu par e-mail et peut se connecter ou changer son mot de passe.
        $existant = $this->utilisateurs->trouverParEmailMemeSupprime($email);
        if ($existant !== null) {
            if ($existant['supprime_le'] === null && (int) $existant['actif'] === 1) {
                $html = $this->app->view()->fetch('emails/compte_existant', [
                    'prenom' => $existant['prenom'],
                    'lienConnexion' => rtrim(Flight::get('config')['url'], '/') . '/connexion',
                    'lienOubli' => rtrim(Flight::get('config')['url'], '/') . '/mot-de-passe-oublie',
                ]);
                Mailer::envoyer($email, t('auth.inscription.existant_sujet'), $html);
            }
            Flash::succes(t('auth.inscription.succes_verif', ['prenom' => $prenom, 'email' => $email]));
            $this->app->redirect('/connexion');
            return;
        }

        $id = $this->utilisateurs->creer(
            trim($donnees['prenom']),
            trim($donnees['nom']),
            trim($donnees['email']),
            $saisie['mot_de_passe']
        );
        Journal::log('creer', 'utilisateur', $id, ['source' => 'inscription']);

        // A-04 : lien de vérification envoyé par e-mail
        if ($this->envoyerLienVerification($id, $prenom, $email)) {
            Flash::succes(t('auth.inscription.succes_verif', ['prenom' => $prenom, 'email' => $email]));
        } else {
            Flash::succes(t('auth.inscription.succes', ['prenom' => $prenom]));
            Flash::erreur(t('auth.inscription.echec_envoi'));
        }
        $this->app->redirect('/connexion');
    }

    // GET /verifier-email/@jeton : clic sur le lien reçu par e-mail
    public function verifierEmail(string $jeton): void
    {
        $ligne = $this->jetons->consommer($jeton, 'verif_email');
        if ($ligne === null) {
            Flash::erreur(t('auth.verification.invalide'));
            $this->app->redirect(Auth::check() ? '/' : '/connexion');
            return;
        }

        $this->utilisateurs->marquerEmailVerifie((int) $ligne['utilisateur_id']);
        Journal::log('verifier_email', 'utilisateur', (int) $ligne['utilisateur_id']);
        Flash::succes(t('auth.verification.succes'));
        $this->app->redirect(Auth::check() ? '/' : '/connexion');
    }

    // POST /verifier-email/renvoyer : bouton « Renvoyer le lien » du bandeau (utilisateur connecté)
    public function renvoyerVerification(): void
    {
        $utilisateur = Auth::user();
        if ($utilisateur['email_verifie_le'] !== null) {
            Flash::info(t('auth.verification.deja'));
        } elseif ($this->jetons->compterRecents((int) $utilisateur['id'], 'verif_email', 15) >= self::MAX_RENVOIS) {
            Flash::erreur(t('auth.verification.trop'));
        } elseif ($this->envoyerLienVerification((int) $utilisateur['id'], $utilisateur['prenom'], $utilisateur['email'])) {
            Flash::succes(t('auth.verification.renvoye', ['email' => $utilisateur['email']]));
        } else {
            Flash::erreur(t('auth.verification.echec_envoi'));
        }
        $this->app->redirect('/');
    }

    // GET /mot-de-passe-oublie
    public function formulaireOubli(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        $titre = t('auth.oubli.titre');
        render_page('auth/mot_de_passe_oublie', [], $titre, [t('auth.connexion.titre') => '/connexion', $titre => null]);
    }

    // POST /mot-de-passe-oublie
    public function demanderReinitialisation(): void
    {
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        $erreurs = Validator::valider(['email' => $email], ['email' => 'requis|email'], ['email' => t('auth.champ.email')]);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, ['email' => $email]);
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $utilisateur = $this->utilisateurs->trouverParEmail($email);
        // On n'envoie rien si le compte n'existe pas, est désactivé, ou a déjà demandé 3 liens en 15 min…
        if ($utilisateur !== null
            && (int) $utilisateur['actif'] === 1
            && $this->jetons->compterRecents((int) $utilisateur['id'], 'reset_mdp', 15) < self::MAX_RENVOIS) {
            $jeton = $this->jetons->creer((int) $utilisateur['id'], 'reset_mdp', self::DUREE_REINITIALISATION);
            $lien = rtrim(Flight::get('config')['url'], '/') . '/reinitialiser/' . $jeton;
            $html = $this->app->view()->fetch('emails/reinitialisation', [
                'prenom' => $utilisateur['prenom'],
                'lien' => $lien,
                'minutes' => self::DUREE_REINITIALISATION / 60,
            ]);
            Mailer::envoyer($utilisateur['email'], t('auth.oubli.sujet'), $html);
        }

        // … mais on affiche TOUJOURS le même message : impossible de savoir si l'e-mail est inscrit.
        Flash::info(t('auth.oubli.envoye'));
        $this->app->redirect('/connexion');
    }

    // GET /reinitialiser/@jeton : formulaire du nouveau mot de passe (le jeton n'est pas encore consommé)
    public function formulaireReinitialisation(string $jeton): void
    {
        if (!$this->jetons->estValide($jeton, 'reset_mdp')) {
            Flash::erreur(t('auth.reinitialisation.invalide'));
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $titre = t('auth.reinitialisation.titre');
        render_page('auth/reinitialiser', ['jeton' => $jeton], $titre, [$titre => null]);
    }

    // POST /reinitialiser/@jeton
    public function reinitialiser(string $jeton): void
    {
        $saisie = $this->app->request()->data->getData();
        $erreurs = Validator::valider($saisie, ['mot_de_passe' => 'requis|min:8|max:72|confirme'], [
            'mot_de_passe' => t('auth.champ.mot_de_passe'),
        ]);
        if ($erreurs !== []) {
            avec_erreurs($erreurs, []);
            $this->app->redirect('/reinitialiser/' . $jeton);
            return;
        }

        // Consommé seulement maintenant : le lien ne servira plus jamais
        $ligne = $this->jetons->consommer($jeton, 'reset_mdp');
        if ($ligne === null) {
            Flash::erreur(t('auth.reinitialisation.invalide'));
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $id = (int) $ligne['utilisateur_id'];
        $this->utilisateurs->changerMotDePasse($id, $saisie['mot_de_passe']);
        $utilisateur = $this->utilisateurs->trouverParId($id);
        if ($utilisateur !== null) {
            $this->tentatives->effacer($utilisateur['email']); // il peut se reconnecter tout de suite
        }
        Journal::log('reinitialiser_mdp', 'utilisateur', $id);
        Notifier::envoyer($id, t('auth.reinitialisation.notification'));

        Flash::succes(t('auth.reinitialisation.succes'));
        $this->app->redirect('/connexion');
    }

    /**
     * Crée un jeton de vérification et envoie le lien par e-mail. false si l'envoi a échoué.
     */
    private function envoyerLienVerification(int $id, string $prenom, string $email): bool
    {
        $jeton = $this->jetons->creer($id, 'verif_email', self::DUREE_VERIFICATION);
        $lien = rtrim(Flight::get('config')['url'], '/') . '/verifier-email/' . $jeton;
        $html = $this->app->view()->fetch('emails/verification', [
            'prenom' => $prenom,
            'lien' => $lien,
            'heures' => self::DUREE_VERIFICATION / 3600,
        ]);

        return Mailer::envoyer($email, t('auth.verification.sujet'), $html);
    }

    // GET /connexion
    public function formulaireConnexion(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        render_page('auth/connexion', [], t('auth.connexion.titre'), [t('auth.connexion.titre') => null]);
    }

    // POST /connexion
    public function connecter(): void
    {
        $saisie = $this->app->request()->data->getData();
        $email = trim((string) ($saisie['email'] ?? ''));
        $motDePasse = (string) ($saisie['mot_de_passe'] ?? '');

        $ip = $this->app->request()->ip;

        // A-03 : trop d'échecs récents → on refuse AVANT même de vérifier le mot de passe.
        // Même message que l'e-mail existe ou non.
        $minutes = $this->tentatives->minutesDeBlocage($email, $ip);
        if ($minutes > 0) {
            $this->journaliserEchec('connexion_bloquee', $email, $ip, 'trop_de_tentatives');
            avec_erreurs([], ['email' => $email]);
            Flash::erreur(t('auth.connexion.trop_de_tentatives', ['minutes' => $minutes]));
            $this->app->redirect('/connexion');
            return;
        }

        $utilisateur = $email === '' ? null : $this->utilisateurs->trouverParEmail($email);

        // On vérifie TOUJOURS un mot de passe, même si le compte n'existe pas :
        // la réponse prend le même temps, on ne peut pas deviner quels e-mails sont inscrits.
        $hash = $utilisateur['mot_de_passe_hash'] ?? self::HASH_FACTICE;
        $motDePasseOk = password_verify($motDePasse, $hash);

        if ($utilisateur === null || !$motDePasseOk || (int) $utilisateur['actif'] !== 1) {
            $this->tentatives->ajouter($email, $ip);
            $raison = $utilisateur === null ? 'compte_inconnu' : (!$motDePasseOk ? 'mot_de_passe' : 'compte_desactive');
            $this->journaliserEchec('connexion_echouee', $email, $ip, $raison);
            avec_erreurs([], ['email' => $email]);
            Flash::erreur(t('auth.connexion.echec')); // message unique : jamais « e-mail inconnu »
            $this->app->redirect('/connexion');
            return;
        }

        $this->tentatives->effacer($email);
        Auth::connecter($utilisateur);
        Flash::succes(t('auth.connexion.succes', ['prenom' => $utilisateur['prenom']]));
        $this->app->redirect($this->pageApresConnexion());
    }

    /**
     * Connexion échouée ou bloquée → journal (niveau 3). Rattachée au compte quand l'e-mail existe.
     * On ne garde JAMAIS le mot de passe tapé, ni l'e-mail tapé s'il ne correspond à aucun compte
     * (une faute de frappe peut contenir un mot de passe) : seulement la raison et l'adresse IP.
     */
    private function journaliserEchec(string $action, string $email, string $ip, string $raison): void
    {
        $compte = $email === '' ? null : $this->utilisateurs->trouverParEmail($email);
        Journal::log($action, 'utilisateur', $compte === null ? null : (int) $compte['id'], [
            'raison' => $raison,
            'ip' => $ip,
        ]);
    }

    // POST /deconnexion
    public function deconnecter(): void
    {
        Auth::deconnecter();
        Flash::info(t('auth.deconnexion.succes'));
        $this->app->redirect('/');
    }

    /**
     * Page demandée avant la connexion (retenue par ConnecteMiddleware), seulement si c'est une adresse interne.
     */
    private function pageApresConnexion(): string
    {
        $session = Flight::session();
        $page = (string) $session->get('apres_connexion', '/');
        $session->delete('apres_connexion');

        // « /livres » oui ; « //site-pirate.com » ou « https://… » non (redirection ouverte)
        return str_starts_with($page, '/') && !str_starts_with($page, '//') ? $page : '/';
    }

    // Vrai hash bcrypt d'un mot de passe quelconque, utilisé quand l'e-mail n'existe pas
    private const HASH_FACTICE = '$2y$10$1ZrmD/h1kVzU8LiCr/O0Z.Vg56Ek1Xs2CR88HY5Nn12c916UjHbXu';
}
