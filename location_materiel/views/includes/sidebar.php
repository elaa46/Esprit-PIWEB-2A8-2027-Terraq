<?php /* includes/sidebar.php : menu latéral du BackOffice */ ?>
<aside class="back-side">
  <div class="brand"><img class="logo" src="logo.svg" alt=""> TERRAQ <small>Admin</small></div>
  <?php terraqLienPortail(); ?>
  <?php foreach (['dashboard' => '📊 Tableau de bord', 'materiels' => '🚜 Matériel', 'locations' => '📅 Locations'] as $cible => $libelle): ?>
    <a class="lien <?= ($page === $cible || ($cible === 'materiels' && $page === 'materiel') || ($cible === 'locations' && $page === 'location')) ? 'active' : '' ?>" href="admin.php?page=<?= $cible ?>"><?= $libelle ?></a>
  <?php endforeach; ?>
  <a class="lien" href="index.php">↗ Voir le FrontOffice</a>
  <div class="bas"><?= e(terraqNomComplet()) ?><br><?= terraqFormDeconnexion('btn petit secondaire', 'Déconnexion') ?></div>
</aside>
