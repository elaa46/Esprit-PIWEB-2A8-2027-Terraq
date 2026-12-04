<?php /* includes/navbar.php : en-tête et menu du FrontOffice (le lien actif dépend de $page) */ ?>
<?php terraqBarre('location_materiel'); ?> <!-- intégration : barre commune vers tous les modules -->
<header class="top">
  <div class="brand"><img class="logo" src="logo.svg" alt=""> TERRAQ</div>
  <?php if ($compte): ?>
    <?php if (terraqARole(ROLES_ADMIN)): ?><a href="admin.php" class="logout">BackOffice</a><?php endif; ?>
  <?php else: ?>
    <a href="<?= e(terraqUrlConnexion()) ?>" class="logout">Connexion</a>
  <?php endif; ?>
</header>
<nav class="menu">
  <a href="<?= e(terraqUrl('index.php')) ?>">Tableau de bord</a>
  <a href="<?= e(terraqUrl('gestion_agricole/')) ?>">Exploitations</a>
  <a href="<?= e(terraqUrl('blog%20%28article-type%29/index.html#eau')) ?>">Eau</a>
  <a href="<?= e(terraqUrl('blog%20%28article-type%29/assistant.html')) ?>">Assistant IA</a>
  <a href="<?= e(terraqUrl('agriculture_durable/')) ?>">Pratiques</a>
  <a href="index.php" class="<?= $page === 'catalogue' || $page === 'louer' ? 'active' : '' ?>">Location</a>
  <?php if ($compte): ?><a href="index.php?page=mes-locations" class="<?= $page === 'mes-locations' ? 'active' : '' ?>">Mes locations</a><?php endif; ?>
</nav>
