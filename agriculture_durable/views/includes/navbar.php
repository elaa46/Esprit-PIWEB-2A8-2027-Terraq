<?php /* includes/navbar.php : barre de navigation du FrontOffice (étape 5) — le lien actif dépend de $active */ ?>
<?php terraqBarre('agriculture_durable'); ?> <!-- intégration : barre commune vers tous les modules -->
<header>
  <nav class="navbar-front">
    <div class="navbar-container">
      <div class="navbar-brand">TERRAQ</div>
      <ul class="navbar-nav">
        <li><a href="<?= e(terraqUrl('index.php')) ?>">Tableau de bord</a></li>
        <li><a href="<?= e(url('front', 'exploitation')) ?>" class="<?= $active === 'exploitation' ? 'active' : '' ?>">Exploitations</a></li>
        <li><a href="<?= e(terraqUrl('blog%20%28article-type%29/index.html#eau')) ?>">Eau</a></li>
        <li><a href="<?= e(terraqUrl('blog%20%28article-type%29/assistant.html')) ?>">Assistant IA</a></li>
        <li><a href="<?= e(url('front', 'pratique')) ?>" class="<?= $active === 'pratique' ? 'active' : '' ?>">Pratiques</a></li>
        <?php if (Auth::isAdmin()): ?>
          <li><a href="<?= e(entry('back')) ?>" class="nav-admin">Back Office</a></li>
        <?php endif; ?>
        <li><?= terraqFormDeconnexion('btn-logout', 'Déconnexion (' . Auth::user()['nom'] . ')') ?></li>
      </ul>
    </div>
  </nav>
</header>
