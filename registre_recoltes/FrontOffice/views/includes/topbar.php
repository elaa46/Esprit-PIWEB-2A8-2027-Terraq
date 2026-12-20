<?php /* includes/topbar.php : fil d'Ariane */ ?>
<header class="topbar">
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= e(url('accueil')) ?>">Mon espace</a>
        <?php if ($page !== 'accueil'): ?><span aria-hidden="true">/</span><span aria-current="page"><?= e($titre) ?></span><?php endif; ?>
    </nav>
    <small><?= $adminMode || $page === 'admin' ? 'Espace administration' : 'Espace agriculteur' ?></small>
</header>
