<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

http_response_code(404);  // code HTTP 404

$pageTitle = "Page introuvable";  // titre de l'onglet
$currentPage = '404';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container notfound"> <!-- contenu principal de la page -->
    <div class="big fade-in">404</div> <!-- bloc « big » -->
    <h1 class="fade-in" style="--i:1">Cette page n'existe pas</h1> <!-- titre principal -->
    <p class="fade-in" style="--i:2">Le lien est peut-être incorrect ou la page a été déplacée.</p> <!-- paragraphe -->
    <div class="hero-actions fade-in" style="--i:3; justify-content:center"> <!-- bloc « hero-actions » -->
        <a href="index.php" class="btn btn-primary"><?php echo icon('home', 18); ?> Retour à l'accueil</a> <!-- lien en forme de bouton -->
    </div>
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
