/*
 * Recherche instantanée du catalogue (L-02).
 *
 *  - délai de 300 ms après la dernière frappe (une seule requête quand on tape vite) ;
 *  - 2 caractères minimum (0 caractère = liste complète) ;
 *  - la requête précédente est annulée (AbortController) : jamais de résultats qui se croisent ;
 *  - au bout de 8 s sans réponse : message d'erreur, la recherche classique reste possible ;
 *  - l'URL est mise à jour (history.replaceState) : F5 et partage donnent la même liste.
 *
 * Sans JavaScript, le formulaire GET /livres fonctionne tel quel (L-01).
 */
(function () {
    'use strict';

    var DELAI_FRAPPE = 300;
    var DELAI_MAX = 8000;
    var MIN_CARACTERES = 2;

    var formulaire = document.getElementById('form-catalogue');
    var zone = document.getElementById('resultats');
    var etat = document.getElementById('recherche-etat');
    if (!formulaire || !zone || !window.fetch || !window.AbortController) {
        return;
    }
    var champ = formulaire.querySelector('input[name="q"]');
    var urlFragment = formulaire.dataset.rechercheUrl;
    var langueEn = document.documentElement.lang === 'en';
    var textes = {
        chargement: langueEn ? 'Searching…' : 'Recherche en cours…',
        lent: langueEn ? 'The search is taking too long. Try again or press “Search”.' : 'La recherche prend trop de temps. Réessayez ou utilisez le bouton « Rechercher ».',
        erreur: langueEn ? 'The search failed. Press “Search” to try again.' : 'La recherche a échoué. Utilisez le bouton « Rechercher » pour réessayer.'
    };

    var minuterie = null;
    var controleur = null;
    var derniereRequete = new URLSearchParams(new FormData(formulaire)).toString();

    function parametres() {
        var donnees = new URLSearchParams(new FormData(formulaire));
        // on retire les paramètres vides pour garder une URL propre ; on revient en page 1
        Array.from(donnees.keys()).forEach(function (cle) {
            if (donnees.get(cle) === '') {
                donnees.delete(cle);
            }
        });
        donnees.delete('page');
        return donnees.toString();
    }

    function afficherEtat(texte, erreur) {
        etat.textContent = texte;
        etat.classList.toggle('recherche-erreur', !!erreur);
    }

    function lancer() {
        var requete = parametres();
        if (requete === derniereRequete) {
            return;
        }
        derniereRequete = requete;

        if (controleur) {
            controleur.abort(); // la réponse précédente ne nous intéresse plus
        }
        controleur = new AbortController();
        var celuiCi = controleur;
        var tropLong = window.setTimeout(function () {
            celuiCi.abort('delai');
        }, DELAI_MAX);

        zone.setAttribute('aria-busy', 'true');
        afficherEtat(textes.chargement, false);

        fetch(urlFragment + (requete ? '?' + requete : ''), {
            headers: { 'X-Requested-With': 'fetch' },
            signal: celuiCi.signal
        })
            .then(function (reponse) {
                if (!reponse.ok) {
                    throw new Error('HTTP ' + reponse.status);
                }
                return reponse.text();
            })
            .then(function (html) {
                zone.innerHTML = html;
                history.replaceState(null, '', '/livres' + (requete ? '?' + requete : ''));
                var resume = zone.querySelector('.pagination-resume');
                afficherEtat(resume ? resume.textContent.trim() : '', false);
            })
            .catch(function (erreur) {
                if (celuiCi !== controleur) {
                    return; // annulée par une recherche plus récente : rien à signaler
                }
                derniereRequete = null; // permettre de relancer la même recherche
                afficherEtat(celuiCi.signal.reason === 'delai' ? textes.lent : textes.erreur, true);
            })
            .finally(function () {
                window.clearTimeout(tropLong);
                if (celuiCi === controleur) {
                    zone.removeAttribute('aria-busy');
                }
            });
    }

    champ.addEventListener('input', function () {
        window.clearTimeout(minuterie);
        var longueur = champ.value.trim().length;
        if (longueur > 0 && longueur < MIN_CARACTERES) {
            return; // trop court : on attend la suite
        }
        minuterie = window.setTimeout(lancer, DELAI_FRAPPE);
    });

    // Les listes et cases à cocher filtrent tout de suite
    formulaire.addEventListener('change', function (evenement) {
        if (evenement.target !== champ) {
            window.clearTimeout(minuterie);
            lancer();
        }
    });
})();
