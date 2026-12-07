/*
 * Graphiques du tableau de bord admin (T-02) avec Chart.js (chargé depuis le CDN).
 * Chaque <canvas data-graphique='{"libelle", "etiquettes", "valeurs", "horizontal"}'> devient un graphique en barres.
 * Le tableau de données placé juste après reste dans la page : si Chart.js ne se charge pas, il suffit.
 */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    document.querySelectorAll('canvas[data-graphique]').forEach(function (canvas) {
        var donnees;
        try {
            donnees = JSON.parse(canvas.dataset.graphique);
        } catch (erreur) {
            return;
        }
        var horizontal = donnees.horizontal === true;

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: donnees.etiquettes,
                datasets: [{ label: donnees.libelle, data: donnees.valeurs }]
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    // Nombres d'emprunts : axe à partir de 0, graduations entières
                    [horizontal ? 'x' : 'y']: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });

        // Le graphique est affiché : le tableau reste accessible aux lecteurs d'écran, mais n'est plus montré
        var tableau = canvas.nextElementSibling;
        if (tableau && tableau.tagName === 'TABLE') {
            tableau.classList.add('visuellement-cache');
        }
    });
});
