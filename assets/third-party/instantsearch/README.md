# instantsearch.js 1.12.1

Copie de [instantsearch.js](https://github.com/algolia/instantsearch) 1.12.1 (licence MIT, voir `LICENSE`), prise sans modification dans l'archive npm `instantsearch.js-1.12.1.tgz` (`dist/instantsearch.min.js`, identique au fichier servi jusqu'ici par `cdn.jsdelivr.net/instantsearch.js/1/`). Le fichier `.map` n'est pas repris.

Version figée volontairement, en attendant la migration vers instantsearch.js v4 : la 1.x n'est plus maintenue, et son paquet asset-packagist tire une dizaine de dépendances inutiles (React 15, lodash…). Elle embarque son client Algolia (3.27.1) et expose `window.instantsearch`.

Utilisée par `assets/site/meetups/list.js` et `assets/site/talks/list.js`.
