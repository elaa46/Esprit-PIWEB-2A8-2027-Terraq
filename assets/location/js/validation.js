/* =========================================================
   validation.js : contrôle de saisie JavaScript du module Location de matériel
   Règles dans data-rules : required, min:n, max:n, entier, prix, date, notpast, after:autreChamp
   + calcul du montant en direct (même formule que LocationController::calculerMontant en PHP)
   Le PHP refait toujours les mêmes contrôles.
   ========================================================= */
(function () {
    function aujourdhui() { return new Date().toISOString().slice(0, 10); }

    function verifier(champ) {
        var v = champ.value.trim();
        var regles = (champ.getAttribute('data-rules') || '').split('|');
        for (var i = 0; i < regles.length; i++) {
            var r = regles[i].split(':'), nom = r[0], param = r[1];
            if (nom === 'required' && v === '') return 'Ce champ est obligatoire.';
            if (v === '') continue;
            if (nom === 'min' && v.length < +param) return 'Au moins ' + param + ' caractères.';
            if (nom === 'max' && v.length > +param) return 'Au maximum ' + param + ' caractères.';
            if (nom === 'entier' && (!/^\d+$/.test(v) || +v < 1)) return 'Nombre entier supérieur ou égal à 1.';
            if (nom === 'prix') {
                var p = v.replace(',', '.');
                if (!/^\d{1,6}(\.\d{1,2})?$/.test(p) || +p <= 0) return 'Prix invalide (nombre > 0).';
            }
            if (nom === 'date' && !/^\d{4}-\d{2}-\d{2}$/.test(v)) return 'Date invalide.';
            if (nom === 'notpast' && v < aujourdhui()) return 'La date ne peut pas être dans le passé.';
            if (nom === 'after') {
                var autre = champ.form.querySelector('[name="' + param + '"]');
                if (autre && autre.value && v < autre.value) return 'La date de fin doit être après la date de début.';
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
        });
        form.addEventListener('submit', function (ev) {
            var premier = null;
            champs.forEach(function (champ) {
                var m = verifier(champ);
                afficher(champ, m);
                if (m && !premier) premier = champ;
            });
            if (premier) { ev.preventDefault(); premier.focus(); }
        });
    });

    // Confirmation avant une suppression / annulation
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });

    // Liste déroulante du statut (BackOffice) : le formulaire part dès qu'on choisit une valeur
    document.querySelectorAll('select[data-envoi-auto]').forEach(function (liste) {
        liste.addEventListener('change', function () { liste.form.submit(); });
    });

    // Montant en direct : jours × prix par jour × quantité, remise dès N jours
    var resume = document.getElementById('resume');
    if (resume) {
        var form = resume.closest('form');
        var calculer = function () {
            var opt = form.querySelector('#champMateriel').selectedOptions[0];
            var debut = form.querySelector('[name="dateDebut"]').value;
            var fin = form.querySelector('[name="dateFin"]').value;
            var qte = parseInt(form.querySelector('[name="quantite"]').value, 10);
            if (!opt || !opt.dataset.prix || !debut || !fin || fin < debut || !(qte >= 1)) {
                resume.textContent = 'Choisissez un matériel, une quantité et des dates valides pour voir le montant.';
                return;
            }
            var jours = Math.round((new Date(fin) - new Date(debut)) / 86400000) + 1;
            var montant = parseFloat(opt.dataset.prix) * qte * jours;
            var remise = jours >= +resume.dataset.remiseJours;
            if (remise) montant *= 1 - parseFloat(resume.dataset.remiseTaux);
            resume.textContent = jours + ' jour(s) × ' + qte + ' exemplaire(s) = ' + montant.toFixed(2).replace('.', ',') + ' DT'
                + (remise ? ' (remise longue durée incluse)' : '');
        };
        form.addEventListener('input', calculer);
        form.addEventListener('change', calculer);
        calculer();
    }
})();
