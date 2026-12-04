<?php /* layout.php : assemble les parties communes (includes/) autour de la page demandée (pages/) */ ?>
<!doctype html>
<html lang="fr">
<head>
    <?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php terraqBarre('registre_recoltes'); ?> <!-- intégration : barre commune vers tous les modules -->
<a class="skip" href="#contenu">Aller au contenu</a>
<div class="app-shell">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="workspace">
        <?php require __DIR__ . '/includes/topbar.php'; ?>
        <main id="contenu" tabindex="-1">
            <?php require __DIR__ . '/includes/flash.php'; ?>
            <?php require __DIR__ . '/pages/' . $page . '.php'; ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
