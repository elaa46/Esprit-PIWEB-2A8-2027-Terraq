<?php /* includes/sidebar.php : menu latéral du BackOffice */ ?>
<aside class="back-side">
  <div class="terraq-marque terraq-marque--clair"><span class="terraq-marque__t" aria-hidden="true">T</span>Location <small>Admin</small></div> <!-- même marque que les autres modules -->
  <?php terraqLienPortail(); ?>
  <?php foreach (['dashboard' => '📊 Tableau de bord', 'materiels' => '🚜 Matériel', 'locations' => '📅 Locations'] as $cible => $libelle): ?>
    <a class="lien <?= ($page === $cible || ($cible === 'materiels' && $page === 'materiel') || ($cible === 'locations' && $page === 'location')) ? 'active' : '' ?>" href="index.php?page=<?= $cible ?>"><?= $libelle ?></a>
  <?php endforeach; ?>
  <a class="lien" href="../FrontOffice/index.php">↗ Voir le FrontOffice</a>
  <div class="bas"><?= e(terraqNomComplet()) ?><br><?= terraqFormDeconnexion('btn petit secondaire', 'Déconnexion') ?></div>
</aside>
