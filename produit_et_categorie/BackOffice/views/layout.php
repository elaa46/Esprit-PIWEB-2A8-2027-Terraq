<?php
/**
 * Layout principal : inclut tous les blocs communs et place le contenu
 * propre à chaque page ($content) au milieu.
 *
 * Variables reçues (envoyées par Controller::render()) :
 *   $title        titre de l'onglet <title>
 *   $currentPage  clé de la page courante (pour le lien actif de la sidebar)
 *   $content      HTML de la page (déjà généré)
 */
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/sidebar.php';
?>
    <div class="overlay" id="overlay"></div>
    <!-- ======== sidebar-nav end =========== -->

    <!-- ======== main-wrapper start =========== -->
    <main class="main-wrapper">
        <?php require_once __DIR__ . '/partials/header.php'; ?>

        <section class="content">
            <?php echo $content; ?>
        </section>

        <?php require_once __DIR__ . '/partials/footer.php'; ?>
    </main>
    <!-- ======== main-wrapper end =========== -->

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
