document.addEventListener('DOMContentLoaded', () => {
  // Confirmation avant une suppression.
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirm || 'Confirmer cette opération ?')) {
        event.preventDefault();
      }
    });
  });

  // Validation côté navigateur : améliore l'expérience, mais PHP reste obligatoire.
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.querySelectorAll('input, textarea, select').forEach(field => {
      field.addEventListener('input', () => field.setCustomValidity(''));
      field.addEventListener('change', () => field.setCustomValidity(''));
    });

    form.addEventListener('submit', event => {
      // Un champ texte obligatoire ne doit pas contenir uniquement des espaces.
      const requiredTextFields = form.querySelectorAll(
        'input[required]:not([type="number"]):not([type="password"]), textarea[required]'
      );
      for (const field of requiredTextFields) {
        if (field.value.trim() === '') {
          field.setCustomValidity('Ce champ est obligatoire.');
          event.preventDefault();
          field.reportValidity();
          field.focus();
          return;
        }
      }

      if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
        return;
      }

      // Les surfaces et périmètres doivent être des nombres strictement positifs.
      for (const field of form.querySelectorAll('input[type="number"]')) {
        const value = field.valueAsNumber;
        if (field.value !== '' && (!Number.isFinite(value) || value <= 0)) {
          event.preventDefault();
          field.setCustomValidity('La valeur doit être un nombre strictement positif.');
          field.reportValidity();
          field.focus();
          return;
        }
      }

      // Confirmation du mot de passe lors de la création d'un compte.
      const password = form.querySelector('input[name="password"]');
      const confirm = form.querySelector('input[name="password_confirm"]');
      if (password && confirm && password.value !== confirm.value) {
        event.preventDefault();
        confirm.setCustomValidity('Les deux mots de passe ne correspondent pas.');
        confirm.reportValidity();
        confirm.focus();
      }
    });
  });
});
