<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

http_response_code(403);  // code HTTP 403

$pageTitle = "Accès refusé";  // titre de l'onglet
$currentPage = '403';  // page courante (lien actif du menu)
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
    <div class="big fade-in">403</div> <!-- bloc « big » -->
    <h1 class="fade-in" style="--i:1">Accès refusé</h1> <!-- titre principal -->
    <p class="fade-in" style="--i:2"> <!-- paragraphe -->
        <?php if ($moi): ?> <!-- affiché seulement si la condition est vraie -->
            Votre rôle (<?php echo e($moi['nomRole']); ?>) ne donne pas accès à cette page.
        <?php else: ?> <!-- sinon -->
            Connectez-vous avec un compte qui a les droits nécessaires.
        <?php endif; ?> <!-- fin de la condition -->
    </p>
    <div class="hero-actions fade-in" style="--i:3; justify-content:center"> <!-- bloc « hero-actions » -->
        <a href="<?php echo $moi ? 'profil.php' : 'connexion.php'; ?>" class="btn btn-primary"><?php echo icon($moi ? 'user' : 'login', 18); ?> <?php echo $moi ? 'Mon espace' : 'Se connecter'; ?></a> <!-- lien -->
        <a href="index.php" class="btn btn-ghost">Accueil</a> <!-- lien en forme de bouton -->
    </div>
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
