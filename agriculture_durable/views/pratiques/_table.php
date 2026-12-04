<?php $today = date('Y-m-d'); ?>
<div class="table-container">
  <table>
    <thead>
      <tr>
        <th><?= sort_link('titre', 'Action durable', $filters, $area, 'pratique') ?></th>
        <th><?= sort_link('categorie', 'Catégorie', $filters, $area, 'pratique') ?></th>
        <th><?= sort_link('exploitation', 'Exploitation', $filters, $area, 'pratique') ?></th>
        <th><?= sort_link('date', 'Date', $filters, $area, 'pratique') ?></th>
        <th><?= sort_link('statut', 'Statut', $filters, $area, 'pratique') ?></th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$pratiques): ?>
        <tr><td colspan="6" class="empty">Aucune action ne correspond à votre recherche.</td></tr>
      <?php endif; ?>
      <?php foreach ($pratiques as $p): ?>
        <tr class="<?= $p['statut'] === 'En cours' ? 'row-highlight' : '' ?>">
          <td><a href="<?= e(url($area, 'pratique', 'show', ['id' => $p['id']])) ?>" class="link"><?= e($p['titre']) ?></a></td>
          <td><?= e($p['categorie']) ?></td>
          <td><?= e($p['exploitation_nom']) ?></td>
          <td><?= date_fr($p['date_application']) ?></td>
          <td>
            <span class="badge <?= badge_class($p['statut']) ?>"><?= e($p['statut']) ?></span>
            <?php if ($p['statut'] === 'Planifiée' && $p['date_application'] && $p['date_application'] < $today): ?>
              <span class="badge badge-retard" title="Date dépassée">En retard</span>
            <?php endif; ?>
          </td>
          <td class="table-actions">
            <a href="<?= e(url($area, 'pratique', 'edit', ['id' => $p['id']])) ?>" class="btn btn-secondary btn-sm">Modifier</a>
            <a href="#modal-delete-<?= (int)$p['id'] ?>" class="btn btn-danger btn-sm">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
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
