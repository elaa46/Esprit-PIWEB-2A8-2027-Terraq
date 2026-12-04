<?php /* includes/flash.php : message affiché une seule fois + rappel du mode administration */ ?>
<?php if ($f = flash()): ?>
    <p class="<?= $f['type'] === 'err' ? 'err' : 'flash' ?>" role="<?= $f['type'] === 'err' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></p>
<?php endif; ?>
<?php if ($erreurs): ?><p class="err" role="alert">Corrigez les champs signalés en rouge.</p><?php endif; ?>
<?php if ($adminMode): ?>
    <p class="admin-note">Vous gérez le registre de <strong><?= e($nomProprietaire) ?></strong>. <a href="index.php?page=admin">Changer de registre</a></p>
<?php endif; ?>
