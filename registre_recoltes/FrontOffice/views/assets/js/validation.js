/* =========================================================
   validation.js : contrôle de saisie JavaScript du Registre des récoltes
   Chaque champ porte ses règles dans data-rules, par exemple : data-rules="required|min:2|max:100"
   Règles : required, min:n, max:n (longueur), date, notfuture, poids (nombre > 0, 2 décimales)
   Le PHP refait TOUJOURS les mêmes contrôles (on ne fait jamais confiance au navigateur).
   ========================================================= */
(function () {
    var messages = {
        required: 'Ce champ est obligatoire.',
        min: function (n) { return 'Au moins ' + n + ' caractères.'; },
        max: function (n) { return 'Au maximum ' + n + ' caractères.'; },
        date: 'Date invalide.',
        notfuture: 'La date ne peut pas être dans le futur.',
        poids: 'Poids invalide (nombre > 0, 2 décimales au maximum).'
    };

    // Renvoie le message d'erreur du champ, ou '' s'il est correct
    function verifier(champ) {
        var valeur = champ.value.trim();
        var regles = (champ.getAttribute('data-rules') || '').split('|');
        for (var i = 0; i < regles.length; i++) {
            var parties = regles[i].split(':');
            var nom = parties[0], param = parseInt(parties[1], 10);
            if (nom === 'required' && valeur === '') return messages.required;
            if (valeur === '') continue;                               // champ facultatif vide : rien à vérifier
            if (nom === 'min' && valeur.length < param) return messages.min(param);
            if (nom === 'max' && valeur.length > param) return messages.max(param);
            if (nom === 'date' && !/^\d{4}-\d{2}-\d{2}$/.test(valeur)) return messages.date;
            if (nom === 'notfuture') {
                var aujourdhui = new Date().toISOString().slice(0, 10);
                if (valeur > aujourdhui) return messages.notfuture;
            }
            if (nom === 'poids') {
                var p = valeur.replace(',', '.');
                if (!/^\d{1,8}(\.\d{1,2})?$/.test(p) || parseFloat(p) <= 0) return messages.poids;
            }
        }
        return '';
    }

    function afficher(champ, message) {
        var zone = champ.form.querySelector('.field-error[data-for="' + champ.name + '"]');
        if (zone) zone.textContent = message;
        champ.classList.toggle('is-invalid', message !== '');
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var champs = form.querySelectorAll('[data-rules]');
        champs.forEach(function (champ) {
            champ.addEventListener('blur', function () { afficher(champ, verifier(champ)); });
            champ.addEventListener('input', function () { if (champ.classList.contains('is-invalid')) afficher(champ, verifier(champ)); });
        });
        form.addEventListener('submit', function (ev) {
            var premier = null;
            champs.forEach(function (champ) {
                var m = verifier(champ);
                afficher(champ, m);
                if (m && !premier) premier = champ;
            });
            if (premier) { ev.preventDefault(); premier.focus(); }   // on bloque l'envoi tant qu'il y a une erreur
        });
    });

    // Confirmation avant une suppression (remplace onsubmit="return confirm(...)")
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });
})();
