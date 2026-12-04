<?php /* includes/flash.php : message affiché une seule fois après une action */ ?>
<?php if ($flash = pull_flash()): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
