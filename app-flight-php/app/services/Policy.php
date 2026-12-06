<?php

declare(strict_types=1);

namespace app\services;

/**
 * Règles de droits sur les données. Utilisées dans les contrôleurs (refus = 403)
 * ET dans les vues (afficher ou non un bouton).
 */
class Policy
{
    public const MAX_EMPRUNTS = 3;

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
            return 'Vous avez atteint la limite de ' . self::MAX_EMPRUNTS . ' emprunts en cours.';
        }

        return true;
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
