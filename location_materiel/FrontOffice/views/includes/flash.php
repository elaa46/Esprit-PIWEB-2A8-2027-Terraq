<?php /* includes/flash.php : message affiché une seule fois */ ?>
<?php if ($f = flash()): ?><p class="flash <?= $f['type'] === 'err' ? 'err' : '' ?>" role="status"><?= e($f['message']) ?></p><?php endif; ?>
<?php if ($erreurs): ?><p class="flash err" role="alert">Corrigez les champs signalés en rouge.</p><?php endif; ?>
