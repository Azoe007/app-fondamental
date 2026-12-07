<?php

// Authentication texts (sign-up, sign-in) — Ayman
return [
    'champ.prenom' => 'First name',
    'champ.nom' => 'Last name',
    'champ.email' => 'Email address',
    'champ.mot_de_passe' => 'Password',
    'champ.mot_de_passe_aide' => 'At least 8 characters.',
    'champ.confirmation' => 'Confirm password',
    'annuler' => 'Cancel',

    'inscription.titre' => 'Create an account',
    'inscription.bouton' => 'Create my account',
    'inscription.erreurs' => 'The account was not created: please fix the highlighted fields.',
    'inscription.recapitulatif' => 'Please fix the following:',
    'inscription.succes' => 'Welcome :prenom, your account has been created.',
    'inscription.deja_compte' => 'Already have an account?',

    'connexion.titre' => 'Sign in',
    'connexion.bouton' => 'Sign in',
    'connexion.echec' => 'Incorrect email or password.',
    'connexion.trop_de_tentatives' => 'Too many sign-in attempts. Try again in :minutes min.',
    'connexion.succes' => 'Hello :prenom, you are signed in.',
    'connexion.oubli' => 'Forgot your password?',
    'connexion.pas_de_compte' => 'No account yet?',

    'deconnexion.succes' => 'You are signed out.',
    'session_expiree' => 'Your session has expired, please sign in again.',

    'inscription.succes_verif' => 'Welcome :prenom! A confirmation email has been sent to :email.',
    'inscription.echec_envoi' => 'The confirmation email could not be sent. Sign in, then use “Resend the link”.',

    'verification.sujet' => 'Confirm your email address — Library',
    'verification.bandeau' => 'Confirm your address :email to be able to borrow books (check your spam folder).',
    'verification.renvoyer' => 'Resend the link',
    'verification.renvoye' => 'A new confirmation link has been sent to :email.',
    'verification.deja' => 'Your email address is already confirmed.',
    'verification.trop' => 'Too many requests: please try again in a few minutes.',
    'verification.echec_envoi' => 'The email could not be sent. Please try again later.',
    'verification.invalide' => 'This link is invalid or has expired. Sign in to request a new one.',
    'verification.succes' => 'Thank you, your email address is confirmed.',
    'verification.mail_bonjour' => 'Hello :prenom,',
    'verification.mail_texte' => 'To confirm your email address, click the button below. This link is valid for :heures hours and works only once.',
    'verification.mail_bouton' => 'Confirm my address',
    'verification.mail_lien' => 'If the button does not work, copy this link into your browser:',
    'verification.mail_ignorer' => 'If you did not sign up, simply ignore this email.',

    'oubli.titre' => 'Forgot password',
    'oubli.intro' => 'Enter the email address of your account: we will send you a link to choose a new password.',
    'oubli.bouton' => 'Send the link',
    'oubli.envoye' => 'If an account exists with this address, an email has just been sent to it. The link is valid for 1 hour.',
    'oubli.sujet' => 'Choose a new password — Library',
    'oubli.mail_texte' => 'You asked to change your password. Click the button below: this link is valid for :minutes minutes and works only once.',
    'oubli.mail_bouton' => 'Choose a new password',
    'oubli.mail_ignorer' => 'If you did not ask for this, ignore this email: your current password remains valid.',

    'reinitialisation.titre' => 'New password',
    'reinitialisation.bouton' => 'Save the new password',
    'reinitialisation.invalide' => 'This link is invalid or has expired. Please make a new request.',
    'reinitialisation.succes' => 'Your password has been changed. You can sign in.',
    'reinitialisation.notification' => 'Your password has been changed. If this was not you, contact the library.',
];
