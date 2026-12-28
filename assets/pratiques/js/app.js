/* TERRAQ (Pratiques durables) - Recherche / filtre / tri dynamiques (AJAX) + validation des formulaires */
(function () {
  'use strict';

  // ---------- 1. Liste dynamique : recherche, filtres, tri sans rechargement ----------
  var form = document.getElementById('filter-form');
  if (form) {
    var target = document.querySelector(form.dataset.target);
    var timer = null;
    var request = null;

    var refresh = function () {
      clearTimeout(timer);
      if (request) request.abort();
      var current = new AbortController();
      request = current;
      var qs = new URLSearchParams(new FormData(form));
      var visible = qs.toString();
      qs.set('ajax', '1');
      fetch(form.action + '?' + qs.toString(), { signal: current.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) {
          if (!r.ok || r.redirected) throw new Error('Actualisation impossible');
          return r.text();
        })
        .then(function (html) {
          if (request !== current) return;
          target.innerHTML = html;
          history.replaceState(null, '', form.action + '?' + visible);
        })
        .catch(function (error) {
          if (error.name !== 'AbortError' && request === current) form.submit();
        }); // repli : rechargement classique
    };

    form.addEventListener('input', function (e) {
      if (e.target.name === 'q') { form.elements.page.value = '1'; clearTimeout(timer); timer = setTimeout(refresh, 250); }
    });
    form.addEventListener('change', function (e) {
      if (e.target.tagName === 'SELECT') { form.elements.page.value = '1'; refresh(); }
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); form.elements.page.value = '1'; refresh(); });

    // Tri par clic sur l'en-tête de colonne
    document.addEventListener('click', function (e) {
      var a = e.target.closest('.sort-link');
      var page = e.target.closest('.page-link');
      if (page) {
        e.preventDefault();
        form.elements.page.value = page.dataset.page;
        refresh();
        return;
      }
      if (!a) return;
      e.preventDefault();
      form.elements.page.value = '1';
      form.elements.sort.value = a.dataset.sort;
      form.elements.dir.value = a.dataset.dir;
      refresh();
    });
  }

  // ---------- 2. Validation des formulaires (mêmes règles que PHP) ----------
  // Le message rouge s'affiche sous le champ : à la sortie du champ, pendant la saisie
  // (une fois le champ visité) et à l'envoi du formulaire.
  var today = function () {
    var d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  };
  var val = function (f, n) { return ((f.elements[n] || {}).value || '').trim(); };
  var validLabel = function (value, minimumLetters) {
    return (value.match(/\p{L}/gu) || []).length >= minimumLetters
      && /^[\p{L}\p{M}\p{N}\p{Zs}'’.,()\/%+–-]+$/u.test(value);
  };

  var rules = {
    pratique: function (f) {
      var err = {}, statut = val(f, 'statut'), date = val(f, 'date_application'), titre = val(f, 'titre');
      if (!titre) err.titre = 'Le titre est obligatoire.';
      else if (Array.from(titre).length < 3) err.titre = 'Le titre doit contenir au moins 3 caractères.';
      else if (Array.from(titre).length > 150) err.titre = 'Le titre ne doit pas dépasser 150 caractères.';
      else if (!validLabel(titre, 3))
        err.titre = 'Le titre doit contenir au moins 3 lettres, sans symboles comme *, # ou @.';

      if (!val(f, 'categorie')) err.categorie = 'Veuillez choisir une catégorie.';
      if (!val(f, 'exploitation_id')) err.exploitation_id = 'Veuillez choisir une exploitation.';

      if (statut === 'Planifiée' && date && date < today()) err.date_application = 'Une action planifiée ne peut pas avoir une date passée.';
      if (statut === 'Réalisée' && !date) err.date_application = 'Une action réalisée exige une date.';
      else if (statut === 'Réalisée' && date > today()) err.date_application = 'Une action réalisée ne peut pas avoir une date future.';

      if (val(f, 'description').length > 1000) err.description = 'La description ne doit pas dépasser 1000 caractères.';
      return err;
    },
    exploitation: function (f) {
      var err = {}, sup = val(f, 'superficie').replace(',', '.'), nom = val(f, 'nom');
      var localisation = val(f, 'localisation'), typeCulture = val(f, 'type_culture');
      if (!nom) err.nom = 'Le nom est obligatoire.';
      else if (Array.from(nom).length < 2) err.nom = 'Le nom doit contenir au moins 2 caractères.';
      else if (Array.from(nom).length > 100) err.nom = 'Le nom ne doit pas dépasser 100 caractères.';
      else if (!validLabel(nom, 2)) err.nom = 'Le nom doit contenir au moins 2 lettres, sans symboles comme *, # ou @.';

      if (!localisation) err.localisation = 'La localisation est obligatoire.';
      else if (Array.from(localisation).length > 120) err.localisation = '120 caractères maximum.';
      else if (!validLabel(localisation, 2)) err.localisation = 'La localisation doit contenir au moins 2 lettres, sans symboles comme *, # ou @.';

      if (sup === '') err.superficie = 'La superficie est obligatoire.';
      else if (!/^\d+(?:\.\d{1,2})?$/.test(sup)) err.superficie = 'Nombre avec deux décimales maximum (ex : 12.5).';
      else if (parseFloat(sup) < 0.01) err.superficie = 'La superficie minimale est de 0,01 ha.';
      else if (parseFloat(sup) > 100000) err.superficie = 'Superficie trop grande (100 000 ha maximum).';

      if (Array.from(typeCulture).length > 80) err.type_culture = 'Le type de culture ne doit pas dépasser 80 caractères.';
      else if (typeCulture && !validLabel(typeCulture, 2)) err.type_culture = 'Le type de culture doit contenir au moins 2 lettres, sans symboles comme *, # ou @.';
      return err;
    }
  };

  // Champs dont la validité dépend d'un autre champ
  var linked = { statut: ['date_application'], date_application: ['statut'] };

  function showError(form, name, msg) {
    var span = form.querySelector('[data-for="' + name + '"]');
    var field = form.elements[name];
    if (!span || !field) return;
    var group = span.closest('.form-group');
    span.textContent = msg;
    group.classList.toggle('has-error', !!msg);
    group.classList.toggle('is-valid', !msg && group.classList.contains('touched'));
    field.setAttribute('aria-invalid', msg ? 'true' : 'false');
  }

  // Valide les champs demandés (ou tous) ; renvoie toutes les erreurs du formulaire
  function validate(form, names) {
    var errors = rules[form.dataset.validate](form);
    form.querySelectorAll('[data-for]').forEach(function (span) {
      var n = span.dataset.for;
      if (!names || names.indexOf(n) !== -1) showError(form, n, errors[n] || '');
    });
    return errors;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    // Quand on quitte un champ : on le marque « visité » et on le valide
    form.addEventListener('focusout', function (e) {
      var n = e.target.name;
      if (!n || !form.querySelector('[data-for="' + n + '"]')) return;
      e.target.closest('.form-group').classList.add('touched');
      validate(form, [n].concat(linked[n] || []));
    });

    // Pendant la saisie : on re-valide les champs déjà visités ou en erreur
    var live = function (e) {
      var n = e.target.name;
      if (!n) return;
      var group = e.target.closest('.form-group');
      if (group && (group.classList.contains('touched') || group.classList.contains('has-error')))
        validate(form, [n].concat(linked[n] || []));
    };
    form.addEventListener('input', live);
    form.addEventListener('change', function (e) {
      var n = e.target.name;
      if (n === 'statut' || n === 'date_application') { // règle liée statut ↔ date
        var g = e.target.closest('.form-group'); if (g) g.classList.add('touched');
        validate(form, ['statut', 'date_application']);
      } else { live(e); }
    });

    // À l'envoi : tout est validé, le premier champ en erreur reçoit le focus
    form.addEventListener('submit', function (e) {
      form.querySelectorAll('.form-group').forEach(function (g) { g.classList.add('touched'); });
      var errors = validate(form), first = null;
      form.querySelectorAll('[data-for]').forEach(function (span) {
        if (!first && errors[span.dataset.for]) first = form.elements[span.dataset.for];
      });
      if (first) { e.preventDefault(); first.focus(); }
    });
  });
})();
