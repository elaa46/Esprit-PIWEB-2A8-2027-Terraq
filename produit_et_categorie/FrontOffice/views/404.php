<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../controllers/CategorieController.php';
require_once __DIR__ . '/../controllers/ProduitController.php';

http_response_code(404);

$pageTitle = "Page introuvable";
$currentPage = '404';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?>
</head>

<body>

<?php require_once 'includes/spinner.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<main id="contenu" class="container notfound">
    <div class="big fade-in">404</div>
    <h1 class="fade-in" style="--i:1">Cette page n'existe pas</h1>
    <p class="fade-in" style="--i:2">Le produit ou la catégorie que vous cherchez a peut-être été retiré du catalogue.</p>
    <div class="hero-actions fade-in" style="--i:3; justify-content:center">
        <a href="index.php" class="btn btn-primary"><?php echo icon('home', 18); ?> Retour à l'accueil</a>
        <a href="produits.php" class="btn btn-ghost">Voir les produits</a>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/scripts.php'; ?>

</body>

</html>
