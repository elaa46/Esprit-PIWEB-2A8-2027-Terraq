<?php
// Page de connexion du BackOffice (sans sidebar : n'utilise pas layout.php)
// Variables reçues de SigninBoutiqueController : $erreurs (tableau), $email, $title
require_once __DIR__ . '/../partials/head.php';                       // <head> + preloader
?>
<main class="login-page"> <!-- contenu principal de la page -->
    <div class="login-box"> <!-- bloc « login-box » -->
        <div class="logo"> <!-- bloc « logo » -->
            <span class="logo-mark"><?php echo icon('leaf', 20); ?></span> <!-- élément « logo-mark » -->
            <span>TERRAQ <em>Admin</em></span>
        </div>
        <h1>Connexion</h1> <!-- titre principal -->
        <p class="muted">Gestion des ventes et des commandes en ligne.</p> <!-- texte secondaire -->

        <!-- message flash (ex : "Vous êtes déconnecté.") -->
        <?php $f = flash(); if ($f): ?>
            <div class="alert <?php echo $f['type'] === 'error' ? '' : 'alert-ok'; ?>"><?php echo e($f['message']); ?></div> <!-- bloc « alert » -->
        <?php endif; ?> <!-- fin de la condition -->

        <!-- erreurs renvoyées par AuthBoutiqueController::login() -->
        <?php foreach ($erreurs as $erreur): ?> <!-- boucle : un passage par élément de $erreurs -->
            <div class="alert" role="alert"><?php echo e($erreur); ?></div> <!-- bloc « alert » -->
        <?php endforeach; ?> <!-- fin de la boucle -->

        <form method="post" action="index.php?page=signin" novalidate data-validate> <!-- formulaire envoyé en POST -->
            <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="email">E-mail</label> <!-- étiquette du champ -->
                <input type="email" id="email" name="email" autocomplete="username" value="<?php echo e($email); ?>" data-rules="required|email"> <!-- champ de saisie (email) -->
            </div>
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="password">Mot de passe</label> <!-- étiquette du champ -->
                <input type="password" id="password" name="password" autocomplete="current-password" data-rules="required"> <!-- champ de saisie (password) -->
            </div>
            <button type="submit" class="btn btn-primary">Se connecter</button> <!-- bouton d'envoi -->
        </form> <!-- fin de form -->

        <p class="hint"><strong>Démo :</strong> admin@terraq.tn / Admin@2026</p> <!-- paragraphe -->
        <p class="back-site"><a href="<?php echo FO_URL; ?>home.php">← Retour au site</a></p> <!-- paragraphe -->
    </div>
</main> <!-- fin de main -->
<?php require_once __DIR__ . '/../partials/scripts.php'; ?> <!-- bloc commun « scripts » -->
