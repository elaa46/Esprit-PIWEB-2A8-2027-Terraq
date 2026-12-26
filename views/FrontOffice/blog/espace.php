<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="description" content="Espace agricole et gestion des utilisateurs de TERRAQ.">
  <title>TERRAQ · Espace agricole</title>
  <link rel="stylesheet" href="<?= e(ASSETS_URL) ?>css/portal.css">
  <?php terraqHead('blog'); ?> <!-- intégration : polices + design commun TERRAQ -->
  <script src="<?= e(ASSETS_URL) ?>js/validation.js" defer></script>
  <script src="<?= e(ASSETS_URL) ?>js/portal.js" defer></script>
  <script src="<?= e(ASSETS_URL) ?>js/workspace.js" defer></script>
</head>
<body>
<?php terraqBarre('blog'); ?> <!-- intégration : barre commune vers tous les modules -->
  <header class="bar">
    <a href="#tableau" class="terraq-marque"><span class="terraq-marque__t" aria-hidden="true">T</span>Blog</a> <!-- marque commune TERRAQ -->
    <nav aria-label="Navigation principale">
      <a href="#tableau">Tableau de bord</a><a href="#exploitations">Exploitations</a><a href="#eau">Suivi de l’eau</a><a href="#durabilite">Pratiques durables</a><a href="#assistant-ia">Assistant IA</a><a href="index.php">Blog</a><a href="#compte">Profil</a><a href="<?= e(BO_URL) ?>" id="admin-nav" hidden>Back-office admin</a>
    </nav>
    <a class="account-link" href="#compte" id="account-label">Connexion</a>
  </header>
  <main>
    <section id="workspace" hidden aria-labelledby="workspace-title">
      <div class="hero"><p class="kicker">ESPACE AGRICOLE</p><h1 id="workspace-title">Tableau de bord</h1><p id="workspace-intro"></p></div>
      <p class="notice" role="status" id="workspace-notice" hidden></p>
      <div id="workspace-content"></div>
    </section>
    <section id="compte" hidden aria-labelledby="account-title">
      <div class="hero"><p class="kicker">ESPACE PERSONNEL</p><h1 id="account-title">Mon compte TERRAQ</h1><p>Un seul compte pour tous les modules TERRAQ : connectez-vous ou modifiez votre profil.</p></div>
      <p id="notice" class="notice" role="status" hidden></p>
      <div id="guest" class="account-grid">
        <!-- Intégration : un seul compte pour tout TERRAQ → la connexion et l'inscription se font dans le module Utilisateurs -->
        <article class="panel">
          <h2>Connexion TERRAQ</h2>
          <p>Votre compte TERRAQ sert dans tous les modules : exploitations, pratiques, récoltes, location, boutique et blog.</p>
          <a class="primary" href="<?= e(terraqUrl('views/FrontOffice/utilisateurs/connexion.php')) ?>">Se connecter</a>
          <a class="text-button" href="<?= e(terraqUrl('views/FrontOffice/utilisateurs/inscription.php')) ?>">Créer un compte</a>
        </article>
        <div hidden><!-- ancien formulaire du blog, gardé pour le script portal.js mais jamais affiché -->
        <article class="panel">
          <h2 id="form-title">Connexion</h2>
          <form id="credentials">
            <label id="register-name" hidden>Nom complet<input name="name" autocomplete="name" maxlength="80"></label>
            <label>Adresse e-mail<input name="email" type="email" autocomplete="email" maxlength="254" required></label>
            <label>Mot de passe<input name="password" type="password" autocomplete="current-password" maxlength="72" required></label>
            <small id="password-hint" class="hint" hidden>10 caractères minimum, avec au moins une majuscule, une minuscule et un chiffre.</small>
            <label id="register-confirm" hidden>Confirmer le mot de passe<input name="password_confirm" type="password" autocomplete="new-password" maxlength="72"></label>
            <button class="primary" id="submit-account">Se connecter</button>
          </form>
          <button class="text-button" id="switch" type="button">Créer un compte</button>
          <button class="text-button" id="forgot-open" type="button">Mot de passe oublié ?</button>
          <div id="forgot-panel" hidden>
            <h3>Récupérer mon mot de passe</h3>
            <p>Recevez un lien sécurisé valable 30 minutes.</p>
            <form id="forgot-form">
              <label>Adresse e-mail<input name="email" type="email" maxlength="254" required autocomplete="email"></label>
              <button class="primary">Envoyer le lien</button>
              <button class="text-button" id="forgot-cancel" type="button">Retour à la connexion</button>
            </form>
          </div>
          <div id="reset-panel" hidden>
            <h3>Choisir un nouveau mot de passe</h3>
            <form id="reset-form">
              <label>Nouveau mot de passe<input name="password" type="password" autocomplete="new-password" maxlength="72" minlength="10" required></label>
              <small class="hint">10 caractères minimum, avec majuscule, minuscule et chiffre.</small>
              <label>Confirmer le mot de passe<input name="password_confirm" type="password" autocomplete="new-password" maxlength="72" required></label>
              <button class="primary">Enregistrer le nouveau mot de passe</button>
            </form>
          </div>
        </article>
        <article class="panel providers">
          <h2>Connexion externe</h2>
          <a class="provider" href="index.php/auth/google" id="google"><b class="google-mark" aria-hidden="true">G</b> Continuer avec Google</a>
          <a class="provider" href="index.php/auth/microsoft" id="microsoft"><span class="ms-mark" aria-hidden="true"></span> Continuer avec Microsoft</a>
          <p id="provider-note">Utilisez votre compte Gmail ou Outlook.</p>
        </article>
        </div>
      </div>
      <article class="panel" id="profile" hidden>
        <div class="panel-heading"><h2>Mon profil</h2><button class="outline" id="logout">Se déconnecter</button></div>
        <p class="hint">Compte commun TERRAQ : le mot de passe, les rôles et les comptes se gèrent dans le <a href="<?= e(terraqUrl('views/FrontOffice/utilisateurs/profil.php')) ?>">module Utilisateurs</a>.</p>
        <dl class="profile-details" id="profile-details"></dl>
        <details><summary>Modifier mon profil</summary><form id="profile-form"><label>Nom complet<input name="name" required minlength="2" maxlength="80"></label><label>Téléphone<input name="telephone" type="tel" maxlength="25" autocomplete="tel" inputmode="tel"></label><label>Région<input name="region" maxlength="80"></label><label>Langue préférée<select name="langue"><option>Français</option><option>العربية</option><option>English</option></select></label><button class="primary">Enregistrer le profil</button></form></details>
        <details id="password-box"><summary>Changer mon mot de passe</summary>
          <form id="password-form">
            <label>Mot de passe actuel<input name="current_password" type="password" autocomplete="current-password" maxlength="72" required></label>
            <label>Nouveau mot de passe<input name="new_password" type="password" autocomplete="new-password" maxlength="72" required></label>
            <small class="hint">10 caractères minimum, avec une majuscule, une minuscule et un chiffre. Vos autres sessions seront fermées.</small>
            <label>Confirmer le nouveau mot de passe<input name="confirm_password" type="password" autocomplete="new-password" maxlength="72" required></label>
            <button class="primary">Modifier le mot de passe</button>
          </form>
        </details>
      </article>
    </section>
  </main>
  <footer><strong>TERRAQ</strong><span>Cultiver intelligemment. Préserver durablement.</span></footer>
</body>
</html>
