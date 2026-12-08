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
