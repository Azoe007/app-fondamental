<?php

declare(strict_types=1);

namespace app\services;

use app\models\UtilisateurModel;
use Flight;

/**
 * Utilisateur connecté (A-02). Mêmes signatures que le bouchon de I-10 :
 * le code qui appelle Auth::user(), Auth::role(), Auth::est()… ne change pas.
 *
 * En session, on ne garde que l'id du compte (jamais le mot de passe) et quelques horodatages.
 * À chaque requête, le compte est relu en base : un rôle modifié ou un compte désactivé est pris en compte tout de suite.
 */
class Auth
{
    private static ?array $utilisateur = null;
    private static bool $dejaCharge = false;

    public static function user(): ?array
    {
        if (!self::$dejaCharge) {
            self::$dejaCharge = true;
            self::$utilisateur = self::chargerDepuisSession();
        }

        return self::$utilisateur;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id'];
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function est(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /**
     * Ouvre la session de ce compte (après vérification du mot de passe).
     */
    public static function connecter(array $utilisateur): void
    {
        $session = Flight::session();
        $session->regenerate(true); // nouvel identifiant de session : protège contre la fixation de session
        $maintenant = time();
        $session->set('auth_id', (int) $utilisateur['id'])
            ->set('auth_version', (int) $utilisateur['session_version'])
            ->set('auth_debut', $maintenant)
            ->set('auth_activite', $maintenant);

        self::$utilisateur = $utilisateur;
        self::$dejaCharge = true;
    }

    /**
     * Ferme la session de l'utilisateur.
     */
    public static function deconnecter(): void
    {
        self::oublier();
        Flight::session()->regenerate(true);
    }

    /**
     * Relit le compte dont l'id est en session, en vérifiant l'expiration et la validité du compte.
     */
    private static function chargerDepuisSession(): ?array
    {
        $session = Flight::session();
        $id = $session->get('auth_id');
        if ($id === null) {
            return null;
        }

        $limites = Flight::get('config')['session'];
        $maintenant = time();
        $inactif = $maintenant - (int) $session->get('auth_activite', 0) > $limites['inactivite'];
        $tropLong = $maintenant - (int) $session->get('auth_debut', 0) > $limites['duree_max'];
        if ($inactif || $tropLong) {
            self::oublier();
            Flash::info(t('auth.session_expiree'));
            return null;
        }

        $utilisateur = (new UtilisateurModel(Flight::db()))->trouverParId((int) $id);
        // Compte supprimé, désactivé, ou sessions invalidées (changement de mot de passe) → déconnecté
        if ($utilisateur === null
            || (int) $utilisateur['actif'] !== 1
            || (int) $utilisateur['session_version'] !== (int) $session->get('auth_version')) {
            self::oublier();
            return null;
        }

        $session->set('auth_activite', $maintenant);

        return $utilisateur;
    }

    private static function oublier(): void
    {
        Flight::session()
            ->delete('auth_id')
            ->delete('auth_version')
            ->delete('auth_debut')
            ->delete('auth_activite');
        self::$utilisateur = null;
        self::$dejaCharge = true;
    }
}
