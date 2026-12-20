<?php $navUser = currentUser(); $navFlash = takeFlash(); ?>
<?php require_once __DIR__ . '/../../../../assets/terraq.php'; terraqBarre('gestion_agricole'); ?> <!-- intégration : barre commune -->
<header class="site-header">
    <a class="brand terraq-marque" href="<?= e(url('dashboard')) ?>"><span class="terraq-marque__t" aria-hidden="true">T</span>Exploitations</a> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
    <?php if ($navUser): ?>
    <?php if (!isAdmin()): ?>
    <nav class="main-nav" aria-label="Navigation principale">
        <a href="<?= e(url('dashboard')) ?>">Tableau de bord</a>
        <a href="<?= e(url('exploitations')) ?>">Mes exploitations</a>
        <a href="<?= e(url('parcelles')) ?>">Mes parcelles</a>
        <a href="<?= e(url('reports','statistics')) ?>">Statistiques</a>
        <a href="<?= e(url('reports','recommendations')) ?>">Conseils cultures</a>
    </nav>
    <?php endif; ?>
    <div class="nav-user"><span><?= e($navUser['name']) ?> · <?= e($navUser['role']==='admin'?'Admin':'Agriculteur') ?></span>
        <form method="post" action="<?= e(url('auth','logout')) ?>" class="inline-form"><?= csrfField() ?><button class="btn btn-small btn-light" type="submit">Déconnexion</button></form>
    </div>
    <?php else: ?>
    <nav class="main-nav"><a href="<?= e(url('auth','login')) ?>">Connexion</a><a href="<?= e(url('auth','register')) ?>">Inscription</a></nav>
    <?php endif; ?>
</header>
<?php if ($navFlash): ?><div class="container"><div class="alert <?= e($navFlash['type']) ?>" role="status"><?= e($navFlash['message']) ?></div></div><?php endif; ?>
