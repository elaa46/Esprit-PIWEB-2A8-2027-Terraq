<?php /* BackOffice/views/dashboard.php : chiffres clés + disponibilité du matériel aujourd'hui */ ?>
<h1>Tableau de bord</h1>
<p class="sub">Vue d'ensemble des locations de matériel.</p>
<section class="stats">
  <div class="card"><span>Locations</span><b><?= (int) $stats['total'] ?></b></div>
  <div class="card"><span>En attente</span><b><?= (int) $stats['enAttente'] ?></b></div>
  <div class="card"><span>En cours aujourd'hui</span><b><?= (int) $stats['enCours'] ?></b></div>
  <div class="card"><span>Chiffre (confirmées)</span><b><?= dt($stats['chiffre']) ?></b></div>
</section>
<div class="two">
  <section class="card">
    <h2>Disponibilité aujourd'hui</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Matériel</th><th>Libres</th><th>Locations</th></tr></thead>
      <tbody><?php foreach ($materiels as $m): ?>
        <tr><td><?= $m->getIcone() ?> <?= e($m->getNom()) ?><?= $m->isDisponible() ? '' : ' <span class="tag fin">indisponible</span>' ?></td>
            <td><?= $m->getQuantiteLibre() ?> / <?= $m->getQuantiteTotale() ?></td><td><?= $m->getNbLocations() ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </section>
  <section class="card">
    <h2>Dernières locations</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Client</th><th>Matériel</th><th>Statut</th></tr></thead>
      <tbody><?php foreach ($dernieres as $l): ?>
        <tr><td><?= e($l->getNomClient()) ?></td><td><?= e($l->getNomMateriel()) ?></td><td><?= e($l->getStatut()) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <p><a href="index.php?page=locations">Voir toutes les locations →</a></p>
  </section>
</div>
