<?php /* includes/topbar.php : fil d'Ariane du BackOffice */ ?>
<header class="topbar">
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="index.php?page=admin">Administration</a>
        <?php if ($adminMode): ?>
            <span aria-hidden="true">/</span><a href="<?= e(url('accueil')) ?>"><?= e($nomProprietaire) ?></a>
            <?php if ($page !== 'accueil'): ?><span aria-hidden="true">/</span><span aria-current="page"><?= e($titre) ?></span><?php endif; ?>
        <?php endif; ?>
    </nav>
    <small>Espace administration</small>
</header>
