<?php /* Layout du BackOffice : menu et fil d'Ariane de l'administrateur ; le reste est partagé avec le FrontOffice */
$communs = __DIR__ . '/../../FrontOffice/views';                                  // vues partagées
$vue = $page === 'admin' ? __DIR__ . '/pages/admin.php' : $communs . '/pages/' . $page . '.php';
?>
<!doctype html>
<html lang="fr">
<head>
    <?php require $communs . '/includes/head.php'; ?>
</head>
<body>
<?php terraqBarre('registre_recoltes'); ?> <!-- intégration : barre commune vers tous les modules -->
<a class="skip" href="#contenu">Aller au contenu</a>
<div class="app-shell">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="workspace">
        <?php require __DIR__ . '/includes/topbar.php'; ?>
        <main id="contenu" tabindex="-1">
            <?php require $communs . '/includes/flash.php'; ?>
            <?php require $vue; ?>
        </main>
    </div>
</div>
<?php require $communs . '/includes/scripts.php'; ?>
</body>
</html>
