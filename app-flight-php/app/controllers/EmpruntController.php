<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmpruntModel;
use app\models\LivreModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Notifier;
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
}
