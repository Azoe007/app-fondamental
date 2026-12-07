<?php

// Fonctions des formulaires : csrf_field(), old(), erreur(), abort() — écrites par Ayman (I-06, I-07)

use app\services\Csrf;

/**
 * Arrête la requête et affiche la page d'erreur correspondante (403, 404, sinon 500).
 */
function abort(int $code): never
{
    $app = Flight::app();
    $vue = in_array($code, [403, 404], true) ? (string) $code : '500';
    $app->halt($code, $app->view()->fetch('erreurs/' . $vue));
    exit;
}

/**
 * Champ caché à mettre dans chaque <form method="post">.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . Csrf::jeton() . '">';
}

/**
 * Garde en session les erreurs et la saisie, pour les réafficher après la redirection (PRG).
 * Les mots de passe ne sont jamais conservés.
 */
function avec_erreurs(array $erreurs, array $saisie): void
{
    unset($saisie['_csrf'], $saisie['mot_de_passe'], $saisie['mot_de_passe_confirmation'], $saisie['mot_de_passe_actuel']);
    Flight::session()->set('_erreurs', $erreurs)->set('_saisie', $saisie);
}

/**
 * Valeur saisie avant l'erreur (ou la valeur par défaut).
 */
function old(string $champ, string $defaut = ''): string
{
    return (string) (formulaire_precedent()['saisie'][$champ] ?? $defaut);
}

/**
 * Message d'erreur d'un champ, ou null s'il n'y en a pas.
 */
function erreur(string $champ): ?string
{
    return formulaire_precedent()['erreurs'][$champ] ?? null;
}

/**
 * Toutes les erreurs du formulaire précédent (pour le récapitulatif en haut du formulaire).
 */
function erreurs(): array
{
    return formulaire_precedent()['erreurs'];
}

/**
 * Lit une seule fois les erreurs et la saisie gardées en session, puis les efface.
 */
function formulaire_precedent(): array
{
    static $donnees = null;
    if ($donnees === null) {
        $session = Flight::session();
        $donnees = [
            'erreurs' => $session->get('_erreurs', []),
            'saisie' => $session->get('_saisie', []),
        ];
        $session->delete('_erreurs')->delete('_saisie');
    }

    return $donnees;
}
