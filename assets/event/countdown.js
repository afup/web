// Script classique (defer) : compte à rebours des pages du CFP et des votes.
//
// Chaque élément porteur de data-countdown-end (date ISO 8601 avec fuseau) affiche, dans son
// élément #end, le temps restant avec les unités de data-countdown-units (ex. "day,hour"), et
// celles de data-countdown-last-hour-units pendant la dernière heure. Chaque valeur est en gras,
// les libellés suivent la langue de la page (<html lang>). Une fois la date passée : « fini ».
(function () {
    'use strict';

    const durees = {
        day: 24 * 60 * 60 * 1000,
        hour: 60 * 60 * 1000,
        minute: 60 * 1000,
        second: 1000,
    };
    const langue = document.documentElement.lang || 'fr';
    const listes = new Intl.ListFormat(langue, {style: 'long', type: 'conjunction'});
    const nombres = {};
    const formaterUnite = (unite, valeur) => {
        nombres[unite] ??= new Intl.NumberFormat(langue, {style: 'unit', unit: unite, unitDisplay: 'long'});

        return nombres[unite].format(valeur);
    };

    const parties = (restant, unites) => {
        const resultat = [];
        for (const unite of unites) {
            const valeur = Math.floor(restant / durees[unite]);
            restant -= valeur * durees[unite];
            if (valeur > 0) {
                resultat.push(formaterUnite(unite, valeur));
            }
        }

        return resultat;
    };

    const afficher = (cible, textes) => {
        if (textes.length === 0) {
            cible.textContent = 'fini';

            return;
        }

        cible.replaceChildren(...listes.formatToParts(textes).map((partie) => {
            if (partie.type !== 'element') {
                return document.createTextNode(partie.value);
            }
            const gras = document.createElement('strong');
            gras.textContent = partie.value;

            return gras;
        }));
    };

    document.querySelectorAll('[data-countdown-end]').forEach((element) => {
        const cible = element.querySelector('#end');
        const fin = new Date(element.dataset.countdownEnd).getTime();
        const unites = element.dataset.countdownUnits.split(',');
        const unitesDerniereHeure = (element.dataset.countdownLastHourUnits || element.dataset.countdownUnits).split(',');
        if (cible === null || Number.isNaN(fin)) {
            return;
        }

        const mettreAJour = () => {
            const restant = fin - Date.now();
            afficher(cible, restant > 0 ? parties(restant, restant < durees.hour ? unitesDerniereHeure : unites) : []);

            return restant > 0;
        };

        if (mettreAJour()) {
            const intervalle = setInterval(() => {
                if (!mettreAJour()) {
                    clearInterval(intervalle);
                }
            }, 1000);
        }
    });
})();
