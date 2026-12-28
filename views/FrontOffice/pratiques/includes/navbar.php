<?php /* includes/navbar.php : en-tête du FrontOffice (étape 5) — le lien actif dépend de $active
   Un seul en-tête de module au style TERRAQ (classes communes .terraq-entete / .terraq-marque du thème).
   Le menu ne contient QUE les pages du module : les autres modules et la déconnexion sont dans la barre TERRAQ au-dessus. */ ?>
<?php terraqBarre('pratiques'); ?> <!-- intégration : barre commune vers tous les modules -->
<header class="terraq-entete">
  <div class="terraq-entete__inner">
    <a class="terraq-marque" href="<?= e(entry('front')) ?>"><span class="terraq-marque__t" aria-hidden="true">T</span>Pratiques durables</a>
    <nav class="terraq-entete__nav" aria-label="Menu du module Pratiques durables">
      <a href="<?= e(entry('front')) ?>" <?= $active === 'accueil' ? 'aria-current="page"' : '' ?>>Accueil</a>
      <a href="<?= e(url('front', 'pratique')) ?>" <?= $active === 'pratique' ? 'aria-current="page"' : '' ?>>Pratiques</a>
      <a href="<?= e(url('front', 'exploitation')) ?>" <?= $active === 'exploitation' ? 'aria-current="page"' : '' ?>>Exploitations</a>
    </nav>
    <?php if (Auth::isAdmin()): ?><a class="terraq-entete__action" href="<?= e(entry('back')) ?>">Back Office</a><?php endif; ?>
  </div>
</header>
