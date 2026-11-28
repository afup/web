// Script classique (defer) : à l'ajout d'une personne physique, propose un login « PrénomNom »
// à partir des champs prénom et nom. Reprend les règles de l'ancien htdocs/javascript/fonctions.js :
// seuls les caractères de la table ci-dessous sont remplacés (pas de normalize('NFD'), qui changerait
// les logins proposés), chaque mot prend une majuscule initiale, la casse du reste est conservée.
(function () {
    'use strict';

    const remplacements = {
        'à': 'a', 'À': 'a', 'â': 'a', 'Â': 'a', 'æ': 'ae', 'Æ': 'ae',
        'ç': 'c', 'Ç': 'c',
        'é': 'e', 'É': 'e', 'è': 'e', 'È': 'e', 'ê': 'e', 'Ê': 'e', 'ë': 'e', 'Ë': 'e',
        'î': 'i', 'Î': 'i', 'ï': 'i', 'Ï': 'i',
        'ñ': 'n', 'Ñ': 'n',
        'ô': 'o', 'Ô': 'o', 'œ': 'oe', 'Œ': 'oe',
        'ù': 'u', 'Ù': 'u', 'û': 'u', 'Û': 'u', 'ü': 'u', 'Ü': 'u',
        'ÿ': 'y', 'Ÿ': 'y',
        '-': ' ',
    };
    const aRemplacer = new RegExp('[' + Object.keys(remplacements).join('').replace('-', '\\-') + ']', 'g');

    const enMot = (texte) => texte
        .replace(aRemplacer, (caractere) => remplacements[caractere])
        .split(' ')
        .map((mot) => mot.charAt(0).toUpperCase() + mot.slice(1))
        .join('');

    const prenom = document.querySelector('[data-role="field-firstname"]');
    const nom = document.querySelector('[data-role="field-lastname"]');
    const login = document.querySelector('[data-role="field-login"]');
    if (prenom === null || nom === null || login === null) {
        return;
    }

    const proposerLogin = () => {
        login.value = enMot(prenom.value) + enMot(nom.value);
    };
    prenom.addEventListener('blur', proposerLogin);
    nom.addEventListener('blur', proposerLogin);
})();
