<?php if ($filters['page'] > 1 || $hasNext): ?>
  <nav class="pagination" aria-label="Pagination">
    <?php if ($filters['page'] > 1): ?>
      <a class="btn btn-secondary btn-sm page-link" data-page="<?= $filters['page'] - 1 ?>" href="<?= e(url($area, $active, 'index', array_merge($filters, ['page' => $filters['page'] - 1]))) ?>">Précédent</a>
    <?php endif; ?>
    <span>Page <?= (int)$filters['page'] ?></span>
    <?php if ($hasNext): ?>
      <a class="btn btn-secondary btn-sm page-link" data-page="<?= $filters['page'] + 1 ?>" href="<?= e(url($area, $active, 'index', array_merge($filters, ['page' => $filters['page'] + 1]))) ?>">Suivant</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
