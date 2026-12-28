<?php /* includes/sidebar.php : menu latéral du BackOffice — le lien actif dépend de $active */ ?>
<aside class="admin-sidebar">
  <div class="terraq-marque terraq-marque--clair"><span class="terraq-marque__t" aria-hidden="true">T</span>Pratiques <small>Admin</small></div> <!-- marque commune TERRAQ -->
  <?php terraqLienPortail(); ?>
  <nav>
    <a href="<?= e(url('back', 'dashboard')) ?>" class="<?= $active === 'dashboard' ? 'active' : '' ?>">📊 Tableau de bord</a>
    <a href="<?= e(url('back', 'pratique')) ?>" class="<?= $active === 'pratique' ? 'active' : '' ?>">🌱 Pratiques durables</a>
    <a href="<?= e(url('back', 'exploitation')) ?>" class="<?= $active === 'exploitation' ? 'active' : '' ?>">🚜 Exploitations</a>
    <a href="<?= e(entry('front')) ?>" class="to-front">↗ Voir le Front Office</a>
    <?= terraqFormDeconnexion('btn-logout', 'Déconnexion (' . Auth::user()['nom'] . ')') ?>
  </nav>
</aside>
