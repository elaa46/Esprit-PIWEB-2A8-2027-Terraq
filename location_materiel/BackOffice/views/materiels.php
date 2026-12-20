<?php /* BackOffice/views/materiels.php : liste du matériel (CRUD) */ ?>
<div class="row-head"><h1>Matériel</h1><a class="btn" href="index.php?page=materiel">+ Ajouter du matériel</a></div>
<section class="card">
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="materiels">
    <label>Recherche<input type="search" name="q" value="<?= e($recherche) ?>"></label>
    <label>Catégorie<select name="categorie"><option value="">Toutes</option>
      <?php foreach (Materiel::CATEGORIES as $c): ?><option <?= $categorie === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select></label>
    <button class="btn">Filtrer</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Nom</th><th>Catégorie</th><th>Prix / jour</th><th>Exemplaires</th><th>Locations</th><th>État</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($materiels as $m): ?>
      <tr>
        <td><?= $m->getIcone() ?> <strong><?= e($m->getNom()) ?></strong></td>
        <td><?= e($m->getCategorie()) ?></td>
        <td><?= dt($m->getPrixJour()) ?></td>
        <td><?= $m->getQuantiteLibre() ?> libres / <?= $m->getQuantiteTotale() ?></td>
        <td><?= $m->getNbLocations() ?></td>
        <td><span class="tag <?= $m->isDisponible() ? 'ok' : 'fin' ?>"><?= $m->isDisponible() ? 'Disponible' : 'Indisponible' ?></span></td>
        <td class="actions">
          <a class="btn petit secondaire" href="index.php?page=materiel&amp;id=<?= (int) $m->getIdMateriel() ?>">Modifier</a>
          <form class="inline" method="post" action="index.php?page=materiels" data-confirm="Supprimer ce matériel ?">
            <?= champCsrf() ?><input type="hidden" name="action" value="supprimerMateriel"><input type="hidden" name="id" value="<?= (int) $m->getIdMateriel() ?>">
            <button class="btn petit danger">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
