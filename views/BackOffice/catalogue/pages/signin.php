<?php
// Page de connexion du BackOffice (sans sidebar : elle n'utilise pas layout.php)
// Variables reçues de SigninCatalogueController : $erreurs (tableau), $email (texte), $title
require_once __DIR__ . '/../partials/head.php';                       // <head> + preloader
?>

<main class="login-page"> <!-- contenu principal de la page -->
    <div class="login-box"> <!-- bloc « login-box » -->
        <!-- logo -->
        <div class="logo terraq-marque"> <!-- bloc « logo » -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Catalogue <em>Admin</em></span>
        </div>
        <h1>Connexion</h1> <!-- titre principal -->
        <p class="muted">Espace réservé aux administrateurs du catalogue.</p> <!-- texte secondaire -->

        <!-- message flash (ex : "Vous êtes déconnecté.") -->
        <?php $f = flash(); if ($f): ?>
            <div class="alert alert-<?php echo $f['type'] === 'error' ? 'error' : 'ok'; ?>"><?php echo e($f['message']); ?></div> <!-- bloc « alert » -->
        <?php endif; ?> <!-- fin de la condition -->

        <!-- erreurs de connexion renvoyées par AuthCatalogueController::login() -->
        <?php foreach ($erreurs as $erreur): ?> <!-- boucle : un passage par élément de $erreurs -->
            <div class="alert alert-error" role="alert"><?php echo e($erreur); ?></div> <!-- bloc « alert » -->
        <?php endforeach; ?> <!-- fin de la boucle -->

        <!-- novalidate : on laisse notre propre contrôle JS (admin.js) afficher les erreurs -->
        <form method="post" action="index.php?page=signin" novalidate data-validate> <!-- formulaire envoyé en POST -->
            <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="email">E-mail</label> <!-- étiquette du champ -->
                <input type="email" id="email" name="email" autocomplete="username" value="<?php echo e($email); ?>" data-rules="required|email"> <!-- champ de saisie (email) -->
            </div>
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="password">Mot de passe</label> <!-- étiquette du champ -->
                <input type="password" id="password" name="password" autocomplete="current-password" data-rules="required"> <!-- champ de saisie (password) -->
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button> <!-- bouton d'envoi -->
        </form> <!-- fin de form -->

        <p class="hint"><strong>Démo :</strong> admin@terraq.tn / Admin@2026</p> <!-- paragraphe -->
        <p class="back-site"><a href="<?php echo FO_URL; ?>index.php">← Retour au catalogue</a></p> <!-- paragraphe -->
    </div>
</main> <!-- fin de main -->

<?php require_once __DIR__ . '/../partials/scripts.php'; ?> <!-- bloc commun « scripts » -->
