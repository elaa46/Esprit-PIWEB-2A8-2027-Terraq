<?php /* includes/sidebar.php : menu latéral (le lien actif dépend de $page) */
$actif = ['fiche' => 'registre', 'recolte' => 'registre', 'categorie' => 'categories'][$page] ?? $page;
$liens = ['accueil' => 'Vue d’ensemble', 'registre' => 'Registre des récoltes', 'categories' => 'Catégories'];
?>
<aside class="sidebar">
    <a class="terraq-marque terraq-marque--clair" href="<?= e(url('accueil')) ?>"><span class="terraq-marque__t" aria-hidden="true">T</span>Récoltes</a> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
    <p class="nav-label">Espace agriculteur</p>
    <nav class="main-nav" aria-label="Navigation principale">
        <?php foreach ($liens as $cible => $libelle): ?>
            <a class="nav-link" href="<?= e(url($cible)) ?>" <?= $actif === $cible ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
        <?php endforeach; ?>
        <?php if ($estAdmin): ?><a class="nav-link" href="../BackOffice/index.php">Administration</a><?php endif; ?>
    </nav>
    <div class="side-account">
        <div><small>Compte TERRAQ · <?= e($compte['nomRole']) ?></small><p><?= e(terraqNomComplet()) ?></p></div>
        <?= terraqFormDeconnexion('', 'Se déconnecter') ?>
    </div>
</aside>
