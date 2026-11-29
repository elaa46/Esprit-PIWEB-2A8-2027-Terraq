<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

if ($moi) {
    rediriger('mot-de-passe.php');  // redirection vers une autre page
}

$email = '';
$erreur = '';
$envoye = false;
$lienDemo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    Securite::exigerCsrf('mot-de-passe-oublie.php');  // contrôle du jeton CSRF
    $email = trim($_POST['email'] ?? '');  // valeur saisie dans le formulaire, sans espaces autour
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {  // vérifie le format de l'e-mail
        $erreur = "Adresse e-mail invalide.";
    } else {  // sinon
        $jeton = (new AuthController())->demanderReinitialisation($email);
        $envoye = true;   // même message que l'e-mail existe ou non (on ne révèle pas les comptes)
        if ($jeton) {
            // Projet local sans serveur d'e-mail : on affiche le lien qui serait envoyé par e-mail
            $lienDemo = 'http://' . $_SERVER['HTTP_HOST'] . FO_URL . 'reinitialiser.php?jeton=' . $jeton;
        }
    }
}

$pageTitle = "Mot de passe oublié";  // titre de l'onglet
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
        <img src="<?php echo IMG_URL; ?>marche.jpg" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
        <h2>Pas de panique</h2> <!-- titre de section -->
        <p>On vous envoie un lien pour choisir un nouveau mot de passe.</p> <!-- paragraphe -->
        <ul> <!-- liste -->
            <li><?php echo icon('clock', 18); ?> Le lien est valable <?php echo DUREE_LIEN_RESET_MINUTES; ?> minutes</li> <!-- élément de liste -->
            <li><?php echo icon('key', 18); ?> Il ne sert qu'une seule fois</li> <!-- élément de liste -->
        </ul>
    </aside> <!-- fin de aside -->

    <section class="auth-main"> <!-- section « auth-main » -->
        <div class="auth-card fade-in"> <!-- bloc « auth-card » -->
            <h1>Mot de passe oublié</h1> <!-- titre principal -->

            <?php if ($envoye): ?> <!-- affiché seulement si la condition est vraie -->
                <div class="alert alert-info" role="status"><?php echo icon('mail', 18); ?> Si un compte existe avec <strong><?php echo e($email); ?></strong>, un lien de réinitialisation vient d'être envoyé.</div> <!-- bloc « alert » -->

                <?php if ($lienDemo): ?> <!-- affiché seulement si la condition est vraie -->
                    <div class="demo-box"> <!-- bloc « demo-box » -->
                        <strong>Mode démonstration</strong> — l'application n'envoie pas de vrais e-mails. Voici le lien qui serait dans l'e-mail :
                        <a href="<?php echo e($lienDemo); ?>" class="reset-link" id="lienReset"><?php echo e($lienDemo); ?></a> <!-- lien -->
                        <button type="button" class="btn btn-ghost btn-sm" id="copierLien"><?php echo icon('receipt', 16); ?> Copier le lien</button> <!-- bouton -->
                    </div>
                <?php endif; ?> <!-- fin de la condition -->
                <p class="auth-foot"><a href="connexion.php"><?php echo icon('back', 16); ?> Retour à la connexion</a></p> <!-- paragraphe -->
            <?php else: ?> <!-- sinon -->
                <p>Entrez l'e-mail de votre compte.</p> <!-- paragraphe -->
                <form method="post" action="mot-de-passe-oublie.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
                    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                    <div class="form-group <?php echo $erreur ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                        <label for="email">E-mail</label> <!-- étiquette du champ -->
                        <div class="input-icon"> <!-- bloc « input-icon » -->
                            <?php echo icon('mail', 18); ?> <!-- valeur affichée par PHP -->
                            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" autocomplete="email" data-rules="required|email"> <!-- champ de saisie (email) -->
                        </div>
                        <?php if ($erreur): ?><p class="field-error"><?php echo e($erreur); ?></p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?php echo icon('mail', 18); ?> Recevoir le lien</button> <!-- bouton d'envoi -->
                </form> <!-- fin de form -->
                <p class="auth-foot"><a href="connexion.php"><?php echo icon('back', 16); ?> Retour à la connexion</a></p> <!-- paragraphe -->
            <?php endif; ?> <!-- fin de la condition -->
        </div>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
