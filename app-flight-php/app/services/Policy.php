<?php

declare(strict_types=1);

namespace app\services;

/**
 * Règles de droits sur les données. Utilisées dans les contrôleurs (refus = 403)
 * ET dans les vues (afficher ou non un bouton).
 */
class Policy
{
    /**
     * Livres « engagés » au plus par lecteur : emprunts en cours + livres mis de côté dans ses demandes
     * envoyées ou prêtes + livres de sa sélection. Passé de 3 à 5 avec le panier, pour pouvoir en demander plusieurs.
     */
    public const MAX_EMPRUNTS = 5;

    public static function peutVoirLivre(array $livre): bool
    {
        if ($livre['supprime_le'] !== null) {
            return Auth::est('admin');
        }
        if ($livre['statut'] === 'publie') {
            return true;
        }

        return self::estAdminOuAuteurDe($livre);
    }

    public static function peutModifierLivre(array $livre): bool
    {
        return self::estAdminOuAuteurDe($livre);
    }

    public static function peutSupprimerLivre(array $livre): bool
    {
        return self::estAdminOuAuteurDe($livre);
    }

    /**
     * @param array $livre doit contenir 'statut', 'supprime_le' et 'disponibles'
     * @return true|string true si l'emprunt est possible, sinon la raison du refus
     */
    public static function peutEmprunter(array $livre, int $empruntsEnCours): true|string
    {
        if (!Auth::check()) {
            return 'Connectez-vous pour emprunter un livre.';
        }
        if ((Auth::user()['email_verifie_le'] ?? null) === null) {
            return 'Vérifiez votre adresse e-mail pour pouvoir emprunter.';
        }
        if ($livre['statut'] !== 'publie' || $livre['supprime_le'] !== null) {
            return 'Ce livre ne peut pas être emprunté.';
        }
        if ((int) $livre['disponibles'] < 1) {
            return 'Plus aucun exemplaire disponible pour le moment.';
        }
        if ($empruntsEnCours >= self::MAX_EMPRUNTS) {
            return t('demandes.limite', ['max' => self::MAX_EMPRUNTS]);
        }

        return true;
    }

    /** Fiche d'une demande d'emprunt : son lecteur ou l'admin. */
    public static function peutVoirDemande(array $demande): bool
    {
        return Auth::est('admin') || (int) $demande['utilisateur_id'] === Auth::id();
    }

    /**
     * Qui peut faire passer une demande de son statut actuel à $vers (en plus de DemandeModel::TRANSITIONS) :
     *   envoyer (panier → envoyee)            : le lecteur, pour sa propre demande
     *   préparer et remettre (→ prete, retiree) : l'admin (la bibliothèque)
     *   annuler (envoyee / prete → annulee)    : le lecteur pour la sienne, ou l'admin
     */
    public static function peutChangerStatutDemande(array $demande, string $vers): bool
    {
        if (!in_array($vers, \app\models\DemandeModel::TRANSITIONS[$demande['statut']] ?? [], true)) {
            return false;
        }
        $estLeLecteur = (int) $demande['utilisateur_id'] === Auth::id();

        return match ($vers) {
            'envoyee' => $estLeLecteur,
            'prete', 'retiree' => Auth::est('admin'),
            'annulee' => $estLeLecteur || Auth::est('admin'),
            default => false,
        };
    }

    public static function peutVoirEmprunt(array $emprunt): bool
    {
        return Auth::est('admin') || (int) $emprunt['utilisateur_id'] === Auth::id();
    }

    private static function estAdminOuAuteurDe(array $livre): bool
    {
        return Auth::est('admin')
            || (Auth::est('auteur') && (int) $livre['auteur_id'] === Auth::id());
    }
}
