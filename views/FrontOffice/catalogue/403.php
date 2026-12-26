<?php
// =========================================================
// 403.php : accès refusé (connecté, mais pas le bon rôle)
// Affichée par AuthCatalogueController::requireRole() ; on utilise __DIR__ car
// cette vue peut être appelée depuis le BackOffice
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // fonctions utiles
require_once __DIR__ . '/includes/icons.php';                         // icônes
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';          // navbar (connecté ?)
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';     // footer
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';       // (cartes produit)

http_response_code(403);                                              // code HTTP "interdit"
$pageTitle = "Accès refusé";                                          // titre de l'onglet
$currentPage = '403';                                                 // aucun lien actif
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require __DIR__ . '/includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require __DIR__ . '/includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container notfound"> <!-- contenu principal de la page -->
    <div class="big fade-in">403</div> <!-- bloc « big » -->
    <h1 class="fade-in" style="--i:1">Accès refusé</h1> <!-- titre principal -->
    <p class="fade-in" style="--i:2">Votre compte n'a pas le rôle nécessaire pour ouvrir cette page. L'administration est réservée aux administrateurs.</p> <!-- paragraphe -->
    <div class="hero-actions fade-in" style="--i:3; justify-content:center"> <!-- bloc « hero-actions » -->
        <a href="<?php echo FO_URL; ?>index.php" class="btn btn-primary"><?php echo icon('home', 18); ?> Retour au catalogue</a> <!-- lien -->
        <a href="<?php echo FO_URL; ?>deconnexion.php" class="btn btn-ghost">Changer de compte</a> <!-- lien -->
    </div>
</main> <!-- fin de main -->

<?php require __DIR__ . '/includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require __DIR__ . '/includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
