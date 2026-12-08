/*
 * Graphiques du tableau de bord admin (T-02) avec Chart.js, servi en local (assets/js/vendor/) : marche hors ligne.
 * Chaque <canvas data-graphique='{"libelle", "etiquettes", "valeurs", "horizontal"}'> devient un graphique en barres.
 * Le tableau de données placé juste après reste dans la page : si Chart.js ne se charge pas, il suffit.
 * Les couleurs viennent des variables CSS --c-graphique-* (app.css) et suivent le thème clair / sombre.
 */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        // Chart.js absent : on retire les zones de dessin vides, le tableau de données reste affiché
        document.querySelectorAll('canvas[data-graphique]').forEach(function (canvas) {
            canvas.hidden = true;
        });
        return;
    }

    function couleurs() {
        var style = getComputedStyle(document.documentElement);
        var lire = function (nom) {
            return style.getPropertyValue(nom).trim();
        };
        return {
            barre: lire('--c-graphique'),
            grille: lire('--c-graphique-grille'),
            texte: lire('--c-graphique-texte'),
            police: getComputedStyle(document.body).fontFamily
        };
    }

    // graphique : un Chart ou sa configuration (mêmes clés data / options)
    function appliquer(graphique, c) {
        var jeu = graphique.data.datasets[0];
        jeu.backgroundColor = c.barre;
        jeu.borderColor = c.barre;
        Object.keys(graphique.options.scales).forEach(function (axe) {
            var echelle = graphique.options.scales[axe];
            echelle.grid = Object.assign({}, echelle.grid, { color: c.grille });
            echelle.border = Object.assign({}, echelle.border, { color: c.grille });
            echelle.ticks = Object.assign({}, echelle.ticks, { color: c.texte, font: { family: c.police } });
        });
    }

    var graphiques = [];

    document.querySelectorAll('canvas[data-graphique]').forEach(function (canvas) {
        var donnees;
        try {
            donnees = JSON.parse(canvas.dataset.graphique);
        } catch (erreur) {
            return;
        }
        var horizontal = donnees.horizontal === true;
        var axeValeurs = horizontal ? 'x' : 'y';
        var axeEtiquettes = horizontal ? 'y' : 'x';
        var echelles = {};
        // Nombres d'emprunts : axe à partir de 0, graduations entières
        echelles[axeValeurs] = { beginAtZero: true, ticks: { precision: 0 } };
        echelles[axeEtiquettes] = { grid: { display: false } };

        var config = {
            type: 'bar',
            data: {
                labels: donnees.etiquettes,
                datasets: [{ label: donnees.libelle, data: donnees.valeurs, borderRadius: 3, maxBarThickness: 48 }]
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: echelles
            }
        };
        // Couleurs posées avant la création : l'animation d'ouverture les utilise déjà
        appliquer(config, couleurs());
        graphiques.push(new Chart(canvas, config));

        // Le graphique est affiché : le tableau reste accessible aux lecteurs d'écran, mais n'est plus montré
        var tableau = canvas.nextElementSibling;
        if (tableau && tableau.tagName === 'TABLE') {
            tableau.classList.add('visuellement-cache');
        }
    });

    // Changement de thème (bouton → data-theme, ou réglage du système) : on recolore
    function recolorer() {
        var c = couleurs();
        graphiques.forEach(function (graphique) {
            appliquer(graphique, c);
            graphique.update();
        });
    }
    new MutationObserver(recolorer).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    if (window.matchMedia) {
        var media = window.matchMedia('(prefers-color-scheme: dark)');
        if (media.addEventListener) {
            media.addEventListener('change', recolorer);
        }
    }
});
