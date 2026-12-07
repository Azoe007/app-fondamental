/*
 * Thème clair / sombre et menu de la colonne latérale sur petit écran (UI-01).
 *
 * Chargé SANS defer dans le <head>, avant la feuille de style : le choix enregistré est posé sur
 * <html data-theme="..."> avant le premier affichage, donc pas de flash du mauvais thème.
 * Sans choix enregistré, le CSS suit prefers-color-scheme (réglage du système).
 */
(function () {
    'use strict';

    var CLE = 'bibliotheque-theme';
    var racine = document.documentElement;
    var systemeSombre = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    // localStorage peut être bloqué (navigation privée, cookies refusés) : on ne casse rien
    function lireChoix() {
        try {
            return localStorage.getItem(CLE);
        } catch (erreur) {
            return null;
        }
    }

    function enregistrerChoix(theme) {
        try {
            localStorage.setItem(CLE, theme);
        } catch (erreur) {
            // le thème reste appliqué pour cette page
        }
    }

    // Sert au CSS : sans JavaScript, le menu reste toujours visible sur mobile
    racine.classList.add('js');

    var choix = lireChoix();
    if (choix === 'light' || choix === 'dark') {
        racine.setAttribute('data-theme', choix);
    }

    function themeActuel() {
        var theme = racine.getAttribute('data-theme');
        if (theme === 'light' || theme === 'dark') {
            return theme;
        }
        return systemeSombre && systemeSombre.matches ? 'dark' : 'light';
    }

    // Le libellé annonce l'action (« Passer au thème sombre »), pas l'état
    function majBouton(bouton) {
        var libelle = themeActuel() === 'dark' ? bouton.dataset.libelleClair : bouton.dataset.libelleSombre;
        bouton.setAttribute('aria-label', libelle);
        bouton.setAttribute('title', libelle);
    }

    function initBascule() {
        var bouton = document.querySelector('.bascule-theme');
        if (!bouton) {
            return;
        }
        bouton.hidden = false; // sans JavaScript, le bouton reste caché et le thème suit le système
        majBouton(bouton);

        bouton.addEventListener('click', function () {
            var nouveau = themeActuel() === 'dark' ? 'light' : 'dark';
            racine.setAttribute('data-theme', nouveau);
            enregistrerChoix(nouveau);
            majBouton(bouton);
        });

        if (systemeSombre && systemeSombre.addEventListener) {
            systemeSombre.addEventListener('change', function () {
                majBouton(bouton);
            });
        }
    }

    // Petit écran : le bouton « Menu » ouvre ou ferme la colonne de navigation ; Échap la referme
    function initMenu() {
        var bouton = document.querySelector('.bouton-menu');
        var entete = document.querySelector('.entete');
        if (!bouton || !entete) {
            return;
        }
        bouton.hidden = false;

        function basculer(ouvert) {
            entete.classList.toggle('entete-ouverte', ouvert);
            bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        }

        bouton.addEventListener('click', function () {
            basculer(bouton.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('keydown', function (evenement) {
            if (evenement.key === 'Escape' && bouton.getAttribute('aria-expanded') === 'true') {
                basculer(false);
                bouton.focus();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initBascule();
        initMenu();
    });
})();
