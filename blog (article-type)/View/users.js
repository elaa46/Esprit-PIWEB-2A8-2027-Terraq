'use strict';
/*
 * Vue « Gestion des utilisateurs » (administrateur) : liste paginée avec recherche/filtres,
 * création, modification, réinitialisation du mot de passe, suppression, journal de sécurité.
 * Tous les contenus dynamiques sont insérés avec textContent (pas d'innerHTML) : pas de XSS.
 */
(() => {
  const $ = id => document.getElementById(id);
  const V = window.TerraqValidation;
  const ROLE_LABELS = { agriculteur: 'Agriculteur', conseiller: 'Conseiller agricole', administrateur: 'Administrateur' };
  const state = { me: null, page: 1, pages: 1, editing: null, timer: 0, auditPage: 1, auditPages: 1 };
  const form = $('user-form');

  const make = (tag, text = '', className = '') => {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  const say = (message, error = false) => {
    $('notice').hidden = !message;
    $('notice').classList.toggle('error', error);
    $('notice').textContent = message;
  };
  const roleLabel = role => ROLE_LABELS[role] || role;

  function fillRoles(roles) {
    for (const select of [form.elements.role, $('filter-role')]) {
      const keep = select === $('filter-role') ? 1 : 0; // garde l'option « Tous les rôles »
      while (select.options.length > keep) select.remove(keep);
      for (const role of roles) select.add(new Option(role.label, role.value));
    }
  }
  fillRoles(Object.entries(ROLE_LABELS).map(([value, label]) => ({ value, label })));

  /* ---------- Règles de validation du formulaire ---------- */
  V.bind(form, {
    name: v => V.rules.name(v),
    email: v => (form.elements.email.readOnly ? '' : V.rules.email(v)),
    role: v => (v ? '' : 'Choisissez un rôle.'),
    password: (v, f) => (state.editing || !v ? '' : V.rules.password(v, f.elements.email.value))
  });
  V.meter(form.elements.password);

  function openForm(user = null) {
    state.editing = user;
    V.reset(form);
    form.reset();
    const self = user && state.me && user.id === state.me.id;
    $('user-form-title').textContent = user ? 'Modifier ' + user.name : 'Nouvel utilisateur';
    form.elements.name.value = user?.name || '';
    form.elements.email.value = user?.email || '';
    form.elements.email.readOnly = Boolean(user && user.provider !== 'local');
    form.elements.role.value = user?.role || 'agriculteur';
    form.elements.role.disabled = Boolean(self);
    form.elements.active.checked = user ? Boolean(user.active) : true;
    form.elements.active.disabled = Boolean(self);
    $('user-active-label').hidden = !user;
    $('user-password-label').hidden = Boolean(user);
    $('user-password-hint').hidden = Boolean(user);
    form.hidden = false;
    form.elements.name.focus();
  }
  const closeForm = () => { form.hidden = true; state.editing = null; };
  $('user-new').onclick = () => openForm();
  $('user-cancel').onclick = closeForm;

  function showTemporaryPassword(label, password) {
    const box = $('temp-password');
    box.replaceChildren(
      make('strong', 'Mot de passe temporaire pour ' + label + ' : '),
      make('code', password),
      make('p', 'Transmettez-le de façon sécurisée. Il ne sera plus affiché ; l’utilisateur devra le changer à sa première connexion.')
    );
    box.hidden = false;
  }

  form.onsubmit = async event => {
    event.preventDefault();
    if (!V.check(form)) return;
    const button = $('user-save');
    button.disabled = true;
    try {
      const body = { name: form.elements.name.value, email: form.elements.email.value, role: form.elements.role.value };
      if (state.editing) {
        body.active = form.elements.active.checked;
        if (state.editing.id === state.me.id) { body.role = state.editing.role; body.active = true; }
        await api('/api/users/' + state.editing.id, body, 'PUT');
        say('Utilisateur modifié.');
      } else {
        if (form.elements.password.value) body.password = form.elements.password.value;
        const result = await api('/api/users', body);
        if (result.temporary_password) showTemporaryPassword(result.user.email, result.temporary_password);
        say('Utilisateur créé.');
      }
      closeForm();
      await loadUsers();
      await loadAudit();
    } catch (error) {
      V.server(form, error.fields);
      say(error.message, true);
    } finally { button.disabled = false; }
  };

  /* ---------- Liste ---------- */
  function actionButton(label, handler, className = 'outline') {
    const button = make('button', label, className);
    button.type = 'button';
    button.onclick = async () => {
      button.disabled = true;
      try { await handler(); } catch (error) { say(error.message, true); } finally { button.disabled = false; }
    };
    return button;
  }

  function renderRow(user) {
    const self = user.id === state.me.id;
    const row = $('users').insertRow();
    row.insertCell().textContent = user.name + (self ? ' (vous)' : '');
    row.insertCell().textContent = [user.email, user.provider].filter(Boolean).join(' · ');
    row.insertCell().append(make('span', roleLabel(user.role), 'badge role-' + user.role));
    row.insertCell().append(make('span', user.active ? 'Actif' : 'Désactivé', 'badge ' + (user.active ? 'on' : 'off')));
    row.insertCell().textContent = user.last_login || 'Jamais';
    const cell = row.insertCell();
    const box = make('div', '', 'module-controls');
    box.append(actionButton('Modifier', () => openForm(user)));
    if (!self && user.provider === 'local') {
      box.append(actionButton('Mot de passe', async () => {
        if (!window.confirm('Générer un nouveau mot de passe temporaire pour « ' + user.name + ' » ? Ses sessions seront fermées.')) return;
        const result = await api('/api/users/' + user.id + '/reset-password', {});
        showTemporaryPassword(user.email, result.temporary_password);
        say('Mot de passe réinitialisé.');
        await loadAudit();
      }));
    }
    if (!self) {
      box.append(actionButton('Supprimer', async () => {
        if (!window.confirm('Supprimer définitivement « ' + user.name + ' » ?\nSes exploitations, parcelles, relevés et demandes seront aussi supprimés. Pour conserver les données, désactivez plutôt le compte.')) return;
        await api('/api/users/' + user.id, {}, 'DELETE');
        say('Utilisateur supprimé.');
        await loadUsers();
        await loadAudit();
      }, 'outline danger'));
    }
    cell.append(box);
  }

  async function loadUsers() {
    const params = new URLSearchParams({ page: state.page, q: $('filter').value.trim(), role: $('filter-role').value, active: $('filter-active').value });
    const result = await api('/api/users?' + params);
    if (result.roles && form.elements.role.options.length !== result.roles.length) fillRoles(result.roles);
    state.pages = Math.max(1, Math.ceil(result.total / result.per));
    if (state.page > state.pages) { state.page = state.pages; return loadUsers(); }
    $('users').replaceChildren();
    for (const user of result.items) renderRow(user);
    if (!result.items.length) {
      const cell = $('users').insertRow().insertCell();
      cell.colSpan = 6;
      cell.textContent = 'Aucun utilisateur trouvé.';
    }
    $('users-page').textContent = 'Page ' + state.page + ' sur ' + state.pages + ' · ' + result.total + ' utilisateur(s)';
    $('users-prev').disabled = state.page <= 1;
    $('users-next').disabled = state.page >= state.pages;
  }
  const reload = () => loadUsers().catch(error => say(error.message, true));
  $('filter').oninput = () => { clearTimeout(state.timer); state.timer = setTimeout(() => { state.page = 1; reload(); }, 300); };
  $('filter-role').onchange = $('filter-active').onchange = () => { state.page = 1; reload(); };
  $('users-prev').onclick = () => { state.page--; reload(); };
  $('users-next').onclick = () => { state.page++; reload(); };

  /* ---------- Journal de sécurité ---------- */
  async function loadAudit() {
    if (!state.me?.permissions.includes('users.audit')) return;
    const result = await api('/api/audit?page=' + state.auditPage);
    state.auditPages = Math.max(1, Math.ceil(result.total / result.per));
    $('audit-rows').replaceChildren();
    for (const entry of result.items) {
      const row = $('audit-rows').insertRow();
      for (const value of [entry.cree_le, entry.acteur || '—', entry.action, entry.details, entry.ip]) row.insertCell().textContent = value;
    }
    if (!result.items.length) { const cell = $('audit-rows').insertRow().insertCell(); cell.colSpan = 5; cell.textContent = 'Aucun événement.'; }
    $('audit-page').textContent = 'Page ' + state.auditPage + ' sur ' + state.auditPages;
    $('audit-prev').disabled = state.auditPage <= 1;
    $('audit-next').disabled = state.auditPage >= state.auditPages;
  }
  $('audit-refresh').onclick = () => loadAudit().catch(error => say(error.message, true));
  $('audit-prev').onclick = () => { state.auditPage--; loadAudit().catch(error => say(error.message, true)); };
  $('audit-next').onclick = () => { state.auditPage++; loadAudit().catch(error => say(error.message, true)); };

  /* ---------- Affichage selon les permissions (RBAC côté interface ; le serveur reste l'autorité) ---------- */
  document.addEventListener('terraq:account', event => {
    state.me = event.detail;
    const manage = Boolean(state.me?.permissions.includes('users.manage')) && !state.me.must_change_password;
    $('admin').hidden = !manage;
    $('audit-panel').hidden = !(manage && state.me.permissions.includes('users.audit'));
    $('temp-password').hidden = true;
    closeForm();
    if (manage) { state.page = 1; state.auditPage = 1; reload(); loadAudit().catch(() => {}); }
    else { $('users').replaceChildren(); $('audit-rows').replaceChildren(); }
  });
})();
