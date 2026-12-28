<?php /* includes/flash.php : message affiché une seule fois après une action */ ?>
<?php if ($flash = flash()): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
