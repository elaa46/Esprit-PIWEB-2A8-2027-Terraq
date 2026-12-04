<div class="detail-card">
  <div class="detail-header">
    <h1><?= e($pratique['titre']) ?></h1>
    <span class="badge <?= badge_class($pratique['statut']) ?>"><?= e($pratique['statut']) ?></span>
  </div>

  <div class="detail-row"><div class="detail-label">Catégorie</div><div class="detail-value"><?= e($pratique['categorie']) ?></div></div>
  <div class="detail-row"><div class="detail-label">Date d'application</div><div class="detail-value"><?= date_fr($pratique['date_application']) ?></div></div>
  <div class="detail-row">
    <div class="detail-label">Exploitation</div>
    <div class="detail-value">
      <a class="link" href="<?= e(url($area, 'exploitation', 'show', ['id' => $pratique['exploitation_id']])) ?>"><?= e($pratique['exploitation_nom']) ?></a>
      — <?= e($pratique['localisation']) ?> (<?= number_format((float)$pratique['superficie'], 2, ',', ' ') ?> ha)
    </div>
  </div>
  <div class="detail-row"><div class="detail-label">Description</div><div class="detail-value"><?= nl2br(e($pratique['description'] ?: '—')) ?></div></div>

  <div class="detail-actions">
    <a href="<?= e(url($area, 'pratique', 'edit', ['id' => $pratique['id']])) ?>" class="btn btn-secondary">Modifier</a>
    <a href="<?= e(url($area, 'pratique')) ?>" class="btn btn-primary">Retour à la liste</a>
  </div>
</div>
