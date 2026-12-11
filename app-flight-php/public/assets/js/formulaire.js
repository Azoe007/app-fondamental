/*
 * Anti double envoi (F-01) : dans un formulaire .form-anti-double, le bouton d'envoi est désactivé
 * dès le premier clic. Le serveur reste protégé par le PRG (redirection après chaque POST).
 */
document.addEventListener('submit', function (evenement) {
    var formulaire = evenement.target;
    if (!(formulaire instanceof HTMLFormElement) || !formulaire.classList.contains('form-anti-double')) {
        return;
    }
    if (formulaire.dataset.envoye === '1') {
        evenement.preventDefault(); // deuxième clic : on ignore
        return;
    }
    formulaire.dataset.envoye = '1';
    formulaire.setAttribute('aria-busy', 'true');

    // On désactive après l'envoi (un bouton désactivé tout de suite ne serait pas transmis)
    window.setTimeout(function () {
        formulaire.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (bouton) {
            bouton.disabled = true;
            if (bouton.dataset.texteEnvoi) {
                bouton.textContent = bouton.dataset.texteEnvoi;
            }
        });
    }, 0);
});

// Retour arrière depuis le cache du navigateur : on réactive les formulaires
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form.form-anti-double').forEach(function (formulaire) {
        delete formulaire.dataset.envoye;
        formulaire.removeAttribute('aria-busy');
        formulaire.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (bouton) {
            bouton.disabled = false;
        });
    });
});


(function () {
    var recapitulatif = document.querySelector('.recapitulatif-erreurs');
    if (!recapitulatif) {
        return;
    }
    if (!recapitulatif.hasAttribute('tabindex')) {
        recapitulatif.setAttribute('tabindex', '-1');
    }
    recapitulatif.focus();
})();

/*
 * Perte de connexion (niveau 3, partie 2).
 * 1. Hors ligne au moment d'envoyer : on bloque l'envoi (la saisie reste à l'écran), bandeau + bouton « Réessayer ».
 * 2. Le réseau coupe PENDANT l'envoi : le navigateur affiche sa page d'erreur. On a gardé une copie de la saisie
 *    (sessionStorage, propre à l'onglet, jamais les mots de passe ni le jeton CSRF) et on la remet en revenant.
 * Pas de doublon en réessayant : jeton CSRF, redirection après chaque POST (PRG) et contrôles « déjà fait » côté serveur.
 */
(function () {
    var bandeau = document.querySelector('[data-hors-ligne]');
    if (!bandeau) {
        return;
    }
    var detail = bandeau.querySelector('[data-hors-ligne-detail]');
    var texteHorsLigne = detail ? detail.textContent : '';
    var boutonReessayer = bandeau.querySelector('[data-reessayer]');
    var enAttente = null; // formulaire bloqué faute de réseau
    var CLE = 'brouillon:';
    var DUREE_MAX = 10 * 60 * 1000; // une saisie de plus de 10 min n'est pas remise

    function stockage() {
        try { return window.sessionStorage; } catch (e) { return null; }
    }

    function champsAGarder(formulaire) {
        return Array.prototype.filter.call(formulaire.elements, function (champ) {
            return champ.name && champ.name !== '_csrf' && !champ.disabled
                && ['password', 'file', 'hidden', 'submit', 'button'].indexOf(champ.type) === -1;
        });
    }

    function garder(formulaire) {
        var s = stockage();
        if (!s || formulaire.method.toLowerCase() !== 'post') {
            return;
        }
        var valeurs = {};
        champsAGarder(formulaire).forEach(function (champ) {
            valeurs[champ.name] = (champ.type === 'checkbox' || champ.type === 'radio') ? champ.checked : champ.value;
        });
        try {
            s.setItem(CLE + formulaire.getAttribute('action'), JSON.stringify({ page: location.pathname, quand: Date.now(), valeurs: valeurs }));
        } catch (e) { /* stockage plein ou interdit : tant pis */ }
    }

    function afficher(horsLigne) {
        bandeau.hidden = false;
        if (detail) {
            detail.textContent = horsLigne ? texteHorsLigne : bandeau.dataset.texteRetour;
        }
        boutonReessayer.hidden = horsLigne || enAttente === null;
    }

    // 1. Envoi pendant une coupure
    document.addEventListener('submit', function (evenement) {
        var formulaire = evenement.target;
        if (!(formulaire instanceof HTMLFormElement) || formulaire.method.toLowerCase() !== 'post') {
            return;
        }
        if (navigator.onLine === false) {
            evenement.preventDefault();
            evenement.stopImmediatePropagation();
            enAttente = formulaire;
            delete formulaire.dataset.envoye;
            afficher(true);
            bandeau.setAttribute('tabindex', '-1');
            bandeau.focus();
            return;
        }
        garder(formulaire); // 2. au cas où le réseau coupe pendant l'envoi
    }, true);

    window.addEventListener('offline', function () { afficher(true); });
    window.addEventListener('online', function () {
        if (enAttente === null) {
            bandeau.hidden = true;
            return;
        }
        afficher(false);
    });

    boutonReessayer.addEventListener('click', function () {
        if (enAttente === null || navigator.onLine === false) {
            afficher(true);
            return;
        }
        var formulaire = enAttente;
        enAttente = null;
        bandeau.hidden = true;
        if (formulaire.requestSubmit) {
            formulaire.requestSubmit();
        } else {
            formulaire.submit();
        }
    });

    if (navigator.onLine === false) {
        afficher(true);
    }

    // Une page avec un message de succès : l'envoi précédent est bien arrivé, on jette les copies
    var s = stockage();
    if (!s) {
        return;
    }
    if (document.querySelector('.flash-succes, .alerte-succes:not([data-saisie-recuperee])')) {
        Object.keys(s).forEach(function (cle) {
            if (cle.indexOf(CLE) === 0) { s.removeItem(cle); }
        });
        return;
    }
    // Sinon : remettre une saisie gardée dans un formulaire resté vide (le serveur n'a rien reçu)
    var recuperee = false;
    document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (formulaire) {
        var brut = s.getItem(CLE + formulaire.getAttribute('action'));
        if (!brut) {
            return;
        }
        var copie;
        try { copie = JSON.parse(brut); } catch (e) { return; }
        if (!copie || copie.page !== location.pathname || Date.now() - copie.quand > DUREE_MAX) {
            s.removeItem(CLE + formulaire.getAttribute('action'));
            return;
        }
        var champs = champsAGarder(formulaire);
        var vide = champs.every(function (champ) {
            return champ.type === 'checkbox' || champ.type === 'radio' || champ.tagName === 'SELECT' || champ.value === '' || champ.value === champ.defaultValue;
        });
        if (!vide) {
            return; // le serveur a renvoyé la saisie (erreur de validation) : on n'écrase rien
        }
        champs.forEach(function (champ) {
            if (!(champ.name in copie.valeurs)) { return; }
            if (champ.type === 'checkbox' || champ.type === 'radio') {
                champ.checked = !!copie.valeurs[champ.name];
            } else {
                champ.value = copie.valeurs[champ.name];
            }
        });
        s.removeItem(CLE + formulaire.getAttribute('action'));
        recuperee = true;
    });
    var message = document.querySelector('[data-saisie-recuperee]');
    if (recuperee && message) {
        message.hidden = false;
    }
})();
