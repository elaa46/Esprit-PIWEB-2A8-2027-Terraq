<?php $today = date('Y-m-d'); ?>
<?php if (!$pratiques): ?>
  <div class="cards-empty">Aucune action ne correspond à votre recherche.</div>
<?php endif; ?>

<div class="cards-grid">
  <?php foreach ($pratiques as $p): ?>
    <article class="action-card <?= e(cat_class($p['categorie'])) ?>">
      <span class="cat-label"><?= e($p['categorie']) ?></span>
      <h3><a href="<?= e(url($area, 'pratique', 'show', ['id' => $p['id']])) ?>"><?= e($p['titre']) ?></a></h3>
      <p class="action-farm"><?= e($p['exploitation_nom']) ?></p>
      <div class="action-meta">
        <span class="action-date"><?= date_fr($p['date_application']) ?></span>
        <span>
          <span class="badge <?= badge_class($p['statut']) ?>"><?= e($p['statut']) ?></span>
          <?php if ($p['statut'] === 'Planifiée' && $p['date_application'] && $p['date_application'] < $today): ?>
            <span class="badge badge-retard" title="Date dépassée">En retard</span>
          <?php endif; ?>
        </span>
      </div>
      <div class="action-buttons">
        <a href="<?= e(url($area, 'pratique', 'edit', ['id' => $p['id']])) ?>" class="btn btn-secondary btn-sm">Modifier</a>
        <a href="#modal-delete-<?= (int)$p['id'] ?>" class="btn btn-danger btn-sm">Supprimer</a>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<div class="legend"><?= count($pratiques) ?> résultat(s) · Recherche et filtres dynamiques, sans rechargement · Suppression avec confirmation</div>

<?php foreach ($pratiques as $p): ?>
  <div id="modal-delete-<?= (int)$p['id'] ?>" class="modal">
    <div class="modal-content">
      <div class="modal-header"><h3>Confirmer la suppression</h3></div>
      <form method="post" action="<?= e(url($area, 'pratique', 'delete', ['id' => $p['id']])) ?>">
        <?= Auth::csrfField() ?>
        <div class="modal-body">
          <p>Êtes-vous sûr de vouloir supprimer l'action <strong>« <?= e($p['titre']) ?> »</strong> ?</p>
          <p>Cette action est irréversible.</p>
        </div>
        <div class="modal-actions">
          <button type="submit" class="btn btn-danger">Supprimer</button>
          <a href="#" class="btn btn-secondary">Annuler</a>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
