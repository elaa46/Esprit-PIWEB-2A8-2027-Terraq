<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - TERRAQ</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/variables.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
  <?php require_once __DIR__ . '/../../../assets/terraq.php'; terraqHead('agriculture_durable'); ?> <!-- intégration : design commun TERRAQ -->
</head>
<body>
  <?php terraqBarre('agriculture_durable'); ?> <!-- intégration : barre commune -->
  <div class="login-box">
    <div class="login-brand">TERRAQ<?= $area === 'back' ? ' <small>Admin</small>' : '' ?></div>
    <h1>Connexion</h1>

    <?php if ($flash = pull_flash()): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors['global'])): ?>
      <div class="alert alert-error"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url($area, 'auth', 'login')) ?>" data-validate="login" novalidate>
      <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
        <label for="email">Email</label>
        <input type="text" id="email" name="email" maxlength="150" value="<?= e($email) ?>" placeholder="exemple@mail.com" autocomplete="username">
        <span class="field-error" data-for="email"><?= e($errors['email'] ?? '') ?></span>
      </div>
      <div class="form-group <?= !empty($errors['mot_de_passe']) ? 'has-error' : '' ?>">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password">
        <span class="field-error" data-for="mot_de_passe"><?= e($errors['mot_de_passe'] ?? '') ?></span>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
  </div>
  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
