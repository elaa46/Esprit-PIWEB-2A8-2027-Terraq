<?php
// Intégration : la connexion et l'inscription se font dans le module Utilisateurs (un seul compte pour tout TERRAQ)
require_once __DIR__ . '/../../../config/catalogue.php';
header('Location: ' . terraqUrlInscription());
exit;

// =========================================================
// inscription.php : créer un compte (rôle "user" uniquement)
// Logique dans AuthCatalogueController::register() ; ici on affiche seulement (MVC)
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // session sécurisée + fonctions utiles
require_once __DIR__ . '/includes/icons.php';                         // icônes SVG
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';          // inscription
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';     // utilisé par le footer
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';       // utilisé par les cartes produit

if (AuthCatalogueController::isAuthenticated()) {                              // déjà connecté ?
    rediriger('mon-espace.php');                                      // pas besoin de s'inscrire
}

$errors = [];                                                         // erreurs par champ
$old = ['username' => '', 'email' => ''];                             // valeurs à réafficher après une erreur

if ($_SERVER['REQUEST_METHOD'] === 'POST') {                          // le formulaire a été envoyé
    $auth = new AuthCatalogueController();                                     // contrôleur d'authentification
    $errors = $auth->register($_POST);                                // contrôle PHP + création du compte
    $old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '']; // on garde la saisie
    if (empty($errors)) {                                             // tout s'est bien passé
        flash("Compte créé ! Vous pouvez maintenant vous connecter.");  // message pour la page suivante
        rediriger('connexion.php');                                   // vers la connexion
    }
}

$pageTitle = "Inscription";                                           // titre de l'onglet
$currentPage = 'inscription';                                         // lien actif de la navbar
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
        <span class="eyebrow"><?php echo icon('sprout', 16); ?> Nouveau compte</span> <!-- élément « eyebrow » -->
        <h1>Créer un compte</h1> <!-- titre principal -->
        <p class="muted">Gardez vos produits préférés et suivez les nouveautés de saison.</p> <!-- texte secondaire -->

        <!-- erreur générale (jeton CSRF, base de données...) -->
        <?php if (!empty($errors['global'])): ?> <!-- affiché seulement si la condition est vraie -->
            <div class="alert alert-error" role="alert"><?php echo e($errors['global']); ?></div> <!-- bloc « alert » -->
        <?php endif; ?> <!-- fin de la condition -->

        <!-- novalidate : on utilise notre propre contrôle JavaScript (validation.js) + le contrôle PHP -->
        <form method="post" action="inscription.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
            <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->

            <div class="form-group <?php echo isset($errors['username']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="username">Nom d'utilisateur</label> <!-- étiquette du champ -->
                <input type="text" id="username" name="username" autocomplete="username"
                       value="<?php echo e($old['username']); ?>" data-rules="required|username">
                <?php if (isset($errors['username'])): ?><p class="field-error"><?php echo e($errors['username']); ?></p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            </div>

            <div class="form-group <?php echo isset($errors['email']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="email">E-mail</label> <!-- étiquette du champ -->
                <input type="email" id="email" name="email" autocomplete="email"
                       value="<?php echo e($old['email']); ?>" data-rules="required|email">
                <?php if (isset($errors['email'])): ?><p class="field-error"><?php echo e($errors['email']); ?></p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            </div>

            <div class="form-group <?php echo isset($errors['password']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="password">Mot de passe</label> <!-- étiquette du champ -->
                <input type="password" id="password" name="password" autocomplete="new-password" data-rules="required|strong"> <!-- champ de saisie (password) -->
                <?php if (isset($errors['password'])): ?><p class="field-error"><?php echo e($errors['password']); ?></p> <!-- affiché seulement si la condition est vraie -->
                <?php else: ?><p class="helper">8 caractères minimum, une majuscule et un chiffre.</p><?php endif; ?> <!-- sinon -->
            </div>

            <div class="form-group <?php echo isset($errors['password_confirm']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="password_confirm">Confirmer le mot de passe</label> <!-- étiquette du champ -->
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" data-rules="required|same:password"> <!-- champ de saisie (password) -->
                <?php if (isset($errors['password_confirm'])): ?><p class="field-error"><?php echo e($errors['password_confirm']); ?></p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> Créer mon compte</button> <!-- bouton d'envoi -->
        </form> <!-- fin de form -->

        <p class="auth-switch">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p> <!-- paragraphe -->
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
