<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - TERRAQ Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/variables.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/back.css') ?>">
  <?php require_once __DIR__ . '/../../../assets/terraq.php'; terraqHead('agriculture_durable'); ?> <!-- intégration : design commun TERRAQ -->
</head>
<body class="back">
  <div class="admin-wrapper">
    <aside class="admin-sidebar">
      <div class="navbar-brand">TERRAQ <small>Admin</small></div>
      <?php terraqLienPortail(); ?>
      <nav>
        <a href="<?= e(url('back', 'dashboard')) ?>" class="<?= $active === 'dashboard' ? 'active' : '' ?>">📊 Tableau de bord</a>
        <a href="<?= e(url('back', 'pratique')) ?>" class="<?= $active === 'pratique' ? 'active' : '' ?>">🌱 Pratiques durables</a>
        <a href="<?= e(url('back', 'exploitation')) ?>" class="<?= $active === 'exploitation' ? 'active' : '' ?>">🚜 Exploitations</a>
        <a href="<?= e(entry('front')) ?>" class="to-front">↗ Voir le Front Office</a>
        <form method="post" action="<?= e(url('back', 'auth', 'logout')) ?>" class="logout-form">
          <button type="submit" class="btn-logout">Déconnexion (<?= e(Auth::user()['nom']) ?>)</button>
        </form>
      </nav>
    </aside>
    <div class="admin-main">
      <main class="container">
        <?php if ($flash = pull_flash()): ?>
          <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
        <?php endif; ?>
        <?= $content ?>
      </main>
      <footer><strong>TERRAQ</strong> · Back Office</footer>
    </div>
  </div>
  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
