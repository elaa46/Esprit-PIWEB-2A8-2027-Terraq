<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - TERRAQ</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/variables.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/front.css') ?>">
  <?php require_once __DIR__ . '/../../../assets/terraq.php'; terraqHead('agriculture_durable'); ?> <!-- intégration : design commun TERRAQ -->
</head>
<body>
  <?php terraqBarre('agriculture_durable'); ?> <!-- intégration : barre commune -->
  <header>
    <nav class="navbar-front">
      <div class="navbar-container">
        <div class="navbar-brand">TERRAQ</div>
        <ul class="navbar-nav">
          <li><a href="<?= e(terraqUrl('index.php')) ?>">Tableau de bord</a></li>
          <li><a href="<?= e(url('front', 'exploitation')) ?>" class="<?= $active === 'exploitation' ? 'active' : '' ?>">Exploitations</a></li>
          <li><a href="http://127.0.0.1:3081/index.html#eau">Eau</a></li>
          <li><a href="http://127.0.0.1:3081/assistant.html">Assistant IA</a></li>
          <li><a href="<?= e(url('front', 'pratique')) ?>" class="<?= $active === 'pratique' ? 'active' : '' ?>">Pratiques</a></li>
          <li><a href="<?= e(entry('back')) ?>" class="nav-admin">Back Office</a></li>
          <li>
            <form method="post" action="<?= e(url('front', 'auth', 'logout')) ?>" class="logout-form">
              <button type="submit" class="btn-logout">Déconnexion (<?= e(Auth::user()['nom']) ?>)</button>
            </form>
          </li>
        </ul>
      </div>
    </nav>
  </header>

  <main class="main-front">
    <div class="container">
      <?php if ($flash = pull_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?= $content ?>
    </div>
  </main>

  <footer><strong>TERRAQ</strong> · Cultiver intelligemment. Préserver durablement.</footer>
  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
