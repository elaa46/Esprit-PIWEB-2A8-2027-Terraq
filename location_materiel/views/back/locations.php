<?php /* back/locations.php : toutes les locations (jointure avec le matériel), changement de statut */ ?>
<h1>Locations</h1>
<section class="card">
  <form class="filters" method="get" action="admin.php">
    <input type="hidden" name="page" value="locations">
    <label>Recherche<input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Client ou matériel"></label>
    <label>Statut<select name="statut"><option value="">Tous</option>
      <?php foreach (Location::STATUTS as $s): ?><option <?= $statut === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></label>
    <button class="btn">Filtrer</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Client</th><th>Matériel</th><th>Qté</th><th>Période</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($locations as $l): ?>
      <tr>
        <td><?= e($l->getNomClient()) ?></td>
        <td><?= e($l->getNomMateriel()) ?></td>
        <td><?= (int) $l->getQuantite() ?></td>
        <td><?= dateFr($l->getDateDebut()) ?> → <?= dateFr($l->getDateFin()) ?><br><small><?= e($l->getPeriode()) ?> · <?= $l->getNbJours() ?> j</small></td>
        <td><?= dt($l->getMontant()) ?></td>
        <td>
          <form class="inline" method="post" action="admin.php?page=locations">
            <?= champCsrf() ?><input type="hidden" name="action" value="statut"><input type="hidden" name="id" value="<?= (int) $l->getIdLocation() ?>">
            <select name="statut" onchange="this.form.submit()">
              <?php foreach (Location::STATUTS as $s): ?><option <?= $l->getStatut() === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
          </form>
        </td>
        <td class="actions">
          <a class="btn petit secondaire" href="admin.php?page=location&amp;id=<?= (int) $l->getIdLocation() ?>">Modifier</a>
          <form class="inline" method="post" action="admin.php?page=locations" data-confirm="Supprimer définitivement cette location ?">
            <?= champCsrf() ?><input type="hidden" name="action" value="supprimerLocation"><input type="hidden" name="id" value="<?= (int) $l->getIdLocation() ?>">
            <button class="btn petit danger">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
