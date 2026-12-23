<?php
/**
 * layout.php : assemble tous les blocs communs et place le contenu de la page au milieu
 * (atelier Intégration Template, partie 2, étape 8)
 *
 * Variables reçues de ControllerBoutique::render() :
 *   $title        titre de l'onglet
 *   $currentPage  page courante (lien actif de la sidebar)
 *   $content      HTML de la page, déjà généré
 */
require_once __DIR__ . '/partials/head.php';                          // <html>, <head>, preloader
require_once __DIR__ . '/partials/sidebar.php';                       // menu latéral (lien actif dynamique)
?>
    <div class="overlay" id="overlay"></div> <!-- voile sombre derrière le menu sur téléphone -->

<?php require_once __DIR__ . '/partials/header.php'; ?> <!-- barre du haut + message flash -->

    <!-- ======== contenu propre à chaque page ======== -->
    <main class="content"> <!-- contenu principal de la page -->
        <?php echo $content; ?> <!-- valeur affichée par PHP -->
    </main> <!-- fin de main -->

<?php require_once __DIR__ . '/partials/footer.php'; ?> <!-- pied de page -->
<?php require_once __DIR__ . '/partials/scripts.php'; ?> <!-- scripts JS + fermeture </body></html> -->
