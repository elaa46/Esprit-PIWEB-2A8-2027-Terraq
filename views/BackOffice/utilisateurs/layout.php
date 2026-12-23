<?php
/**
 * Layout principal : inclut tous les blocs communs et place le contenu
 * propre à chaque page ($content) au milieu.
 *
 * Variables reçues (envoyées par ControllerUtilisateurs::render()) :
 *   $title        titre de l'onglet <title>
 *   $currentPage  clé de la page courante (lien actif de la sidebar)
 *   $content      HTML de la page (déjà généré)
 *   $moi          utilisateur connecté
 */
require_once __DIR__ . '/partials/head.php';  // on charge le fichier head.php
require_once __DIR__ . '/partials/sidebar.php';  // on charge le fichier sidebar.php
?>
    <div class="overlay" id="overlay"></div> <!-- bloc « overlay » -->
    <!-- ======== sidebar-nav end =========== -->

    <!-- ======== main-wrapper start =========== -->
    <main class="main-wrapper"> <!-- contenu principal de la page -->
        <?php require_once __DIR__ . '/partials/header.php'; ?> <!-- bloc commun « header » -->

        <section class="content"> <!-- section « content » -->
            <?php echo $content; ?> <!-- valeur affichée par PHP -->
        </section> <!-- fin de section -->

        <?php require_once __DIR__ . '/partials/footer.php'; ?> <!-- bloc commun « footer » -->
    </main> <!-- fin de main -->
    <!-- ======== main-wrapper end =========== -->

<?php require_once __DIR__ . '/partials/scripts.php'; ?> <!-- bloc commun « scripts » -->
