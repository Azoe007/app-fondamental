// Bouton « Imprimer le bordereau » (fiche d'une demande) : ouvre l'impression du navigateur.
document.addEventListener('click', function (evenement) {
    if (evenement.target.closest('[data-imprimer]')) {
        window.print();
    }
});
