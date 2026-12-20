<?php /* includes/navbar.php : en-tête du FrontOffice (le lien actif dépend de $page)
   Un seul en-tête de module au style TERRAQ (classes communes .terraq-entete / .terraq-marque du thème).
   Le menu ne contient QUE les pages du module : les autres modules sont dans la barre TERRAQ au-dessus. */ ?>
<?php terraqBarre('location_materiel'); ?> <!-- intégration : barre commune vers tous les modules -->
<header class="terraq-entete">
  <div class="terraq-entete__inner">
    <a class="terraq-marque" href="index.php"><span class="terraq-marque__t" aria-hidden="true">T</span>Location</a>
    <nav class="terraq-entete__nav" aria-label="Menu du module Location">
      <a href="index.php" <?= $page === 'catalogue' || $page === 'louer' ? 'aria-current="page"' : '' ?>>Catalogue</a>
      <?php if ($compte): ?><a href="index.php?page=mes-locations" <?= $page === 'mes-locations' ? 'aria-current="page"' : '' ?>>Mes locations</a><?php endif; ?>
    </nav>
    <?php if ($compte && terraqARole(ROLES_ADMIN)): ?><a class="terraq-entete__action" href="../BackOffice/index.php">BackOffice</a><?php endif; ?>
  </div>
</header>
