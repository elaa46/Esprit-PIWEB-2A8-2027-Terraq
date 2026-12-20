<?php /* FrontOffice/views/catalogue.php : le matériel à louer (jointure : exemplaires loués aujourd'hui) */ ?>
<h1>Location de matériel</h1>
<p class="sub">Tracteurs, drones et équipements à louer · prix par jour, disponibilité en direct, remise de <?= (int) (REMISE_TAUX * 100) ?> % dès <?= REMISE_DUREE_JOURS ?> jours.</p>

<section class="card">
  <form class="filters" method="get" action="index.php">
    <label>Recherche<input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Tracteur, drone…"></label>
    <label>Catégorie<select name="categorie"><option value="">Toutes</option>
      <?php foreach (Materiel::CATEGORIES as $c): ?><option <?= $categorie === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select></label>
    <button class="btn">Filtrer</button>
    <?php if ($recherche !== '' || $categorie !== ''): ?><a href="index.php">Réinitialiser</a><?php endif; ?>
  </form>

  <?php if (!$materiels): ?>
    <p class="empty">Aucun matériel ne correspond à votre recherche.</p>
  <?php else: ?>
  <div class="grid">
    <?php foreach ($materiels as $m): ?>
      <article class="item">
        <div class="icone" aria-hidden="true"><?= $m->getIcone() ?></div>
        <div class="body">
          <span class="tag"><?= e($m->getCategorie()) ?></span>
          <h3><?= e($m->getNom()) ?></h3>
          <p><?= e($m->getDescription()) ?></p>
          <p class="prix"><?= dt($m->getPrixJour()) ?> <small>/ jour</small></p>
          <p>Libres aujourd'hui : <b><?= $m->getQuantiteLibre() ?> / <?= $m->getQuantiteTotale() ?></b></p>
          <div class="actions">
            <?php if ($compte && terraqARole(ROLES_LOCATION)): ?>
              <a class="btn petit" href="index.php?page=louer&amp;materiel=<?= (int) $m->getIdMateriel() ?>">Louer</a>
            <?php elseif (!$compte): ?>
              <a class="btn petit secondaire" href="<?= e(terraqUrlConnexion(terraqUrl('location_materiel/FrontOffice/index.php?page=louer&materiel=' . $m->getIdMateriel()))) ?>">Se connecter pour louer</a>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
