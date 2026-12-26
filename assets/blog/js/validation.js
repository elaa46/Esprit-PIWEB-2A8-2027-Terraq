'use strict';
/*
 * Validation côté client (Input Validation) — miroir des règles du serveur (config/blog/Core/Validator.php).
 * La validation serveur reste la référence : celle-ci améliore seulement le retour immédiat à l'utilisateur.
 */
(() => {
  const NAME_PATTERN = /^\p{L}[\p{L}\p{M} .'’-]*$/u;
  const rules = {
    name(value) {
      const v = value.trim().replace(/\s+/g, ' ');
      if (!v) return 'Le nom est obligatoire.';
      if (v.length < 2 || v.length > 80) return 'Le nom doit contenir de 2 à 80 caractères.';
      if (!NAME_PATTERN.test(v)) return 'Le nom ne peut contenir que des lettres, espaces, points, apostrophes et tirets.';
      return '';
    },
    email(value) {
      const v = value.trim();
      if (!v) return 'L’adresse e-mail est obligatoire.';
      if (v.length > 254 || !/^[^\s@<>()]+@[^\s@<>()]+\.[^\s@<>()]{2,}$/.test(v)) return 'Adresse e-mail invalide.';
      return '';
    },
    password(value, email = '') {
      if (!value) return 'Le mot de passe est obligatoire.';
      if (new TextEncoder().encode(value).length > 72) return 'Le mot de passe ne doit pas dépasser 72 octets.';
      if ([...value].length < 10) return 'Le mot de passe doit contenir au moins 10 caractères.';
      if (!/\p{Ll}/u.test(value) || !/\p{Lu}/u.test(value) || !/\d/.test(value)) {
        return 'Le mot de passe doit contenir une minuscule, une majuscule et un chiffre.';
      }
      const local = email.split('@')[0].toLowerCase();
      if (local.length >= 4 && value.toLowerCase().includes(local)) return 'Le mot de passe ne doit pas contenir votre identifiant e-mail.';
      return '';
    },
    phone(value) {
      const v = value.trim();
      if (!v) return '';
      if (!/^[+0-9 ()-]{0,25}$/.test(v) || v.replace(/\D/g, '').length < 8) return 'Téléphone invalide (8 chiffres minimum ; caractères autorisés : + ( ) - espace).';
      return '';
    },
    region(value) {
      return value.length > 80 || /[<>]/.test(value) ? 'Région invalide (80 caractères maximum, sans < ni >).' : '';
    }
  };

  const bound = new WeakMap(); // formulaire -> { champ: règle(valeur, formulaire) }

  function show(field, message) {
    field.setCustomValidity(message);
    let box = field.parentElement.querySelector(':scope > .field-error');
    if (!box) {
      box = document.createElement('small');
      box.className = 'field-error';
      box.setAttribute('role', 'alert');
      field.parentElement.append(box);
    }
    box.textContent = message;
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
  }

  const active = field => field && !field.disabled && !field.closest('[hidden]');

  function validateField(form, name) {
    const field = form.elements[name];
    const rule = bound.get(form)?.[name];
    if (!rule || !active(field)) { if (field) show(field, ''); return ''; }
    const message = rule(field.value, form) || '';
    show(field, message);
    return message;
  }

  /** Associe des règles { nomDuChamp: (valeur, formulaire) => message } à un formulaire. */
  function bind(form, map) {
    bound.set(form, map);
    for (const name of Object.keys(map)) {
      const field = form.elements[name];
      if (!field) continue;
      field.addEventListener('input', () => validateField(form, name));
      field.addEventListener('blur', () => validateField(form, name));
    }
  }

  /** À appeler à l'envoi : true si tout est valide, sinon affiche les erreurs et place le focus. */
  function check(form) {
    let first = null;
    for (const name of Object.keys(bound.get(form) || {})) {
      if (validateField(form, name) && !first) first = form.elements[name];
    }
    if (first) { first.focus(); return false; }
    return form.reportValidity();
  }

  /** Affiche les erreurs renvoyées par le serveur ({ champ: message }). */
  function server(form, fields = {}) {
    let first = null;
    for (const [name, message] of Object.entries(fields)) {
      const field = form.elements[name];
      if (!field) continue;
      show(field, message);
      field.addEventListener('input', () => validateField(form, name), { once: true });
      first ??= field;
    }
    first?.focus();
  }

  function reset(form) {
    for (const field of form.elements) if (field.parentElement && field.name) show(field, '');
  }

  function strength(value) {
    let score = 0;
    if ([...value].length >= 10) score++;
    if ([...value].length >= 14) score++;
    if (/\p{Ll}/u.test(value) && /\p{Lu}/u.test(value)) score++;
    if (/\d/.test(value)) score++;
    if (/[^\p{L}\d]/u.test(value)) score++;
    score = Math.min(score, 4);
    return { score, label: ['Très faible', 'Faible', 'Moyen', 'Bon', 'Fort'][value ? score : 0] };
  }

  /** Indicateur de robustesse sous un champ mot de passe. */
  function meter(field, enabled = () => true) {
    const box = document.createElement('small');
    box.className = 'strength';
    box.setAttribute('aria-live', 'polite');
    field.parentElement.append(box);
    field.addEventListener('input', () => {
      const { score, label } = strength(field.value);
      box.textContent = field.value && enabled() ? 'Robustesse : ' + label : '';
      box.dataset.level = String(score);
    });
  }

  window.TerraqValidation = { rules, bind, check, server, reset, strength, meter };
})();
