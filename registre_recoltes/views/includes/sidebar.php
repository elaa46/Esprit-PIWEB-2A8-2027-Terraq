<?php /* includes/sidebar.php : menu latéral (le lien actif dépend de $page) */
$actif = ['fiche' => 'registre', 'recolte' => 'registre', 'categorie' => 'categories'][$page] ?? $page;
$liens = ['accueil' => 'Vue d’ensemble', 'registre' => 'Registre des récoltes', 'categories' => 'Catégories'];
if ($estAdmin) {
    $liens['admin'] = 'Administration';
}
?>
<aside class="sidebar">
    <a class="brand" href="<?= e(url('accueil')) ?>"><span class="brand-mark" aria-hidden="true">❧</span>TERRAQ</a>
    <p class="nav-label">Espace agriculteur</p>
    <nav class="main-nav" aria-label="Navigation principale">
        <?php foreach ($liens as $cible => $libelle): ?>
            <a class="nav-link" href="<?= e(url($cible)) ?>" <?= $actif === $cible ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-account">
        <div><small>Compte TERRAQ · <?= e($compte['nomRole']) ?></small><p><?= e(terraqNomComplet()) ?></p></div>
        <?= terraqFormDeconnexion('', 'Se déconnecter') ?>
    </div>
</aside>
