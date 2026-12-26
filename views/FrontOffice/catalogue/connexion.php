<?php
// Intégration : la connexion et l'inscription se font dans le module Utilisateurs (un seul compte pour tout TERRAQ)
require_once __DIR__ . '/../../../config/catalogue.php';
header('Location: ' . terraqUrlConnexion(FO_URL . 'mon-espace.php'));
exit;

// =========================================================
// connexion.php : se connecter. Après la connexion, on redirige selon le rôle :
// admin -> BackOffice, user -> FrontOffice (atelier Sessions, partie 5 et 6)
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // session sécurisée
require_once __DIR__ . '/includes/icons.php';                         // icônes
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';          // connexion
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';     // footer
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';       // cartes produit

if (AuthCatalogueController::isAuthenticated()) {                              // déjà connecté ?
    rediriger(AuthCatalogueController::hasRole('admin') ? BO_URL : 'mon-espace.php'); // chacun dans son espace
}

$errors = [];                                                         // erreurs à afficher
$email = '';                                                          // e-mail à réafficher

if ($_SERVER['REQUEST_METHOD'] === 'POST') {                          // formulaire envoyé
    $email = trim($_POST['email'] ?? '');                             // on garde l'e-mail saisi
    $auth = new AuthCatalogueController();                                     // contrôleur d'authentification
    $errors = $auth->login($_POST);                                   // CSRF + password_verify + session
    if (empty($errors)) {                                             // connexion réussie
        flash("Bonjour " . $_SESSION['username'] . " !");             // petit message de bienvenue
        rediriger($_SESSION['role'] === 'admin' ? BO_URL : 'mon-espace.php'); // redirection selon le rôle
    }
}

$pageTitle = "Connexion";                                             // titre de l'onglet
$currentPage = 'connexion';                                           // lien actif
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="auth-wrap"> <!-- contenu principal de la page -->
    <section class="auth-card fade-in"> <!-- section « auth-card » -->
        <span class="eyebrow"><?php echo icon('leaf', 16); ?> Bon retour</span> <!-- élément « eyebrow » -->
        <h1>Connexion</h1> <!-- titre principal -->
        <p class="muted">Un seul formulaire pour tout le monde : l'espace s'ouvre selon votre rôle.</p> <!-- texte secondaire -->

        <!-- erreurs renvoyées par AuthCatalogueController::login() -->
        <?php foreach ($errors as $error): ?> <!-- boucle : un passage par élément de $errors -->
            <div class="alert alert-error" role="alert"><?php echo e($error); ?></div> <!-- bloc « alert » -->
        <?php endforeach; ?> <!-- fin de la boucle -->

        <form method="post" action="connexion.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
            <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->

            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="email">E-mail</label> <!-- étiquette du champ -->
                <input type="email" id="email" name="email" autocomplete="email" value="<?php echo e($email); ?>" data-rules="required|email"> <!-- champ de saisie (email) -->
            </div>

            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="password">Mot de passe</label> <!-- étiquette du champ -->
                <input type="password" id="password" name="password" autocomplete="current-password" data-rules="required"> <!-- champ de saisie (password) -->
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?php echo icon('arrow', 18); ?> Se connecter</button> <!-- bouton d'envoi -->
        </form> <!-- fin de form -->

        <p class="auth-switch">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p> <!-- paragraphe -->
        <p class="helper"><strong>Démo :</strong> user@terraq.tn / User@2026 · admin@terraq.tn / Admin@2026</p> <!-- paragraphe -->
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
