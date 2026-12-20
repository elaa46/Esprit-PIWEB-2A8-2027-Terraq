<?php /* includes/sidebar.php : menu latéral du BackOffice (le lien actif dépend de $page) */
$actif = ['fiche' => 'registre', 'recolte' => 'registre', 'categorie' => 'categories'][$page] ?? $page;
?>
<aside class="sidebar">
    <a class="terraq-marque terraq-marque--clair" href="index.php?page=admin"><span class="terraq-marque__t" aria-hidden="true">T</span>Récoltes <small>Admin</small></a> <!-- marque commune TERRAQ -->
    <?php terraqLienPortail(); ?>
    <p class="nav-label">Administration</p>
    <nav class="main-nav" aria-label="Menu du BackOffice">
        <a class="nav-link" href="index.php?page=admin" <?= $actif === 'admin' ? 'aria-current="page"' : '' ?>>Agriculteurs</a>
        <?php if ($adminMode): ?>
            <?php foreach (['accueil' => 'Vue d’ensemble', 'registre' => 'Registre des récoltes', 'categories' => 'Catégories'] as $cible => $libelle): ?>
                <a class="nav-link" href="<?= e(url($cible)) ?>" <?= $actif === $cible ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
        <a class="nav-link" href="../FrontOffice/index.php">↗ Voir le FrontOffice</a>
    </nav>
    <div class="side-account">
        <div><small>Compte TERRAQ · <?= e($compte['nomRole']) ?></small><p><?= e(terraqNomComplet()) ?></p></div>
        <?= terraqFormDeconnexion('', 'Se déconnecter') ?>
    </div>
</aside>
