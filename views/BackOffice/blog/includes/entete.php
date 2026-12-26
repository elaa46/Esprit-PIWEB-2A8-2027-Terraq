<?php
// En-tête commun des pages du BackOffice.
// Variables attendues : $titrePage, $pageActive ('articles' ou 'exploitations'), $css (feuille du FrontOffice), $script
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($titrePage) ?> · BackOffice Blog TERRAQ</title>
<link rel="stylesheet" href="<?= e(ASSETS_URL) ?>css/<?= $css ?>">
<?php terraqHead('blog'); // polices + design commun TERRAQ ?>
<script src="<?= e(ASSETS_URL) ?>js/blog-commun.js" defer></script><script src="<?= e(ASSETS_URL) ?>js/<?= $script ?>" defer></script></head>
<body class="blog-admin-page">
<?php terraqBarre('blog'); // barre commune (modules, compte connecté, déconnexion) ?>
<header class="blog-admin-entete">
  <a href="index.php" class="terraq-marque"><span class="terraq-marque__t" aria-hidden="true">T</span><span>Blog <small>Admin</small></span></a>
  <nav aria-label="Menu du BackOffice">
    <a href="index.php"<?= $pageActive === 'articles' ? ' aria-current="page"' : '' ?>>Articles et types</a>
    <a href="index.php?page=exploitations"<?= $pageActive === 'exploitations' ? ' aria-current="page"' : '' ?>>Exploitations et parcelles</a>
    <a href="<?= e(FO_URL) ?>">Voir le blog</a>
    <?php terraqLienPortail(); ?>
  </nav>
</header>
