<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

$authC = new AuthController();  // nouvel objet AuthController
$jeton = $_POST['jeton'] ?? $_GET['jeton'] ?? '';  // valeur lue dans l'adresse (?...=)
$compte = $authC->utilisateurDuJeton($jeton);   // null si le lien est faux ou expiré
$erreurs = [];  // pas d'erreur au départ

if ($compte && $_SERVER['REQUEST_METHOD'] === 'POST') {
    Securite::exigerCsrf('reinitialiser.php?jeton=' . urlencode($jeton));  // contrôle du jeton CSRF
    $erreurs = $authC->nouveauMotDePasse($compte['idUtilisateur'], $_POST['motDePasse'] ?? '', $_POST['confirmation'] ?? '');  // valeur envoyée par le formulaire
    if (!$erreurs) {  // rien trouvé ?
        flash("Mot de passe modifié. Vous pouvez vous connecter.");  // message affiché une seule fois sur la page suivante
        rediriger('connexion.php?email=' . urlencode($compte['email']));  // redirection vers une autre page
    }
}

$pageTitle = "Nouveau mot de passe";  // titre de l'onglet
$currentPage = 'connexion';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="auth-page"> <!-- contenu principal de la page -->
    <aside class="auth-visual"> <!-- colonne latérale -->
        <img src="<?php echo IMG_URL; ?>semis.jpg" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
        <h2>Un nouveau départ</h2> <!-- titre de section -->
        <p>Choisissez un mot de passe que vous n'utilisez nulle part ailleurs.</p> <!-- paragraphe -->
    </aside> <!-- fin de aside -->

    <section class="auth-main"> <!-- section « auth-main » -->
        <div class="auth-card fade-in"> <!-- bloc « auth-card » -->
            <?php if (!$compte): ?> <!-- affiché seulement si la condition est vraie -->
                <h1>Lien invalide</h1> <!-- titre principal -->
                <div class="alert alert-error" role="alert"><?php echo icon('alert', 18); ?> Ce lien est incorrect, déjà utilisé ou expiré (validité : <?php echo DUREE_LIEN_RESET_MINUTES; ?> minutes).</div> <!-- bloc « alert » -->
                <a href="mot-de-passe-oublie.php" class="btn btn-primary btn-block">Demander un nouveau lien</a> <!-- lien en forme de bouton -->
            <?php else: ?> <!-- sinon -->
                <h1>Nouveau mot de passe</h1> <!-- titre principal -->
                <p>Pour le compte <strong><?php echo e($compte['email']); ?></strong></p> <!-- paragraphe -->

                <form method="post" action="reinitialiser.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
                    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                    <input type="hidden" name="jeton" value="<?php echo e($jeton); ?>"> <!-- champ caché -->

                    <div class="form-group <?php echo classeErreur('motDePasse', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="motDePasse">Nouveau mot de passe</label> <!-- étiquette du champ -->
                        <div class="input-icon"> <!-- bloc « input-icon » -->
                            <?php echo icon('lock', 18); ?> <!-- valeur affichée par PHP -->
                            <input type="password" id="motDePasse" name="motDePasse" autocomplete="new-password" data-rules="required|motdepasse" data-strength="jauge"> <!-- champ de saisie (password) -->
                            <button type="button" class="toggle-mdp" data-target="motDePasse" aria-label="Afficher le mot de passe" aria-pressed="false"><?php echo icon('eye', 18); ?></button> <!-- bouton -->
                        </div>
                        <div class="strength" id="jauge" aria-live="polite"><div class="strength-bars"><span></span><span></span><span></span><span></span></div><span class="strength-text"></span></div> <!-- bloc « strength » -->
                        <?php echo erreurChamp('motDePasse', $erreurs) ?: '<p class="helper">8 caractères, une majuscule, une minuscule et un chiffre.</p>'; ?> <!-- valeur affichée par PHP -->
                    </div>

                    <div class="form-group <?php echo classeErreur('confirmation', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="confirmation">Confirmer</label> <!-- étiquette du champ -->
                        <div class="input-icon"> <!-- bloc « input-icon » -->
                            <?php echo icon('lock', 18); ?> <!-- valeur affichée par PHP -->
                            <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" data-rules="required|same:motDePasse"> <!-- champ de saisie (password) -->
                        </div>
                        <?php echo erreurChamp('confirmation', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>

                    <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> Enregistrer</button> <!-- bouton d'envoi -->
                </form> <!-- fin de form -->
            <?php endif; ?> <!-- fin de la condition -->
        </div>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
