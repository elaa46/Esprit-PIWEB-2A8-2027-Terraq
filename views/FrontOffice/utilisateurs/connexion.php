<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

// Page où revenir après la connexion : seulement une adresse de ce site (évite les redirections vers un site pirate)
$retour = $_POST['retour'] ?? $_GET['retour'] ?? '';  // valeur lue dans l'adresse (?...=)
// Intégration : on accepte le retour vers N'IMPORTE QUEL module du projet (connexion commune)
if (!is_string($retour) || strpos($retour, terraqUrl('')) !== 0 || strpos($retour, '//') !== false) {
    $retour = 'profil.php';
}

if ($moi) {
    rediriger($retour);  // redirection vers une autre page
}

$email = trim($_GET['email'] ?? '');  // valeur lue dans l'adresse (?...=)
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    Securite::exigerCsrf('connexion.php');  // contrôle du jeton CSRF
    $email = trim($_POST['email'] ?? '');  // valeur saisie dans le formulaire, sans espaces autour
    $motDePasse = $_POST['motDePasse'] ?? '';  // valeur envoyée par le formulaire

    if ($email === '' || $motDePasse === '') {
        $erreur = "Entrez votre e-mail et votre mot de passe.";
    } else {  // sinon
        [$ok, $message] = (new AuthController())->connecter($email, $motDePasse);
        if ($ok) {
            flash($message);  // message affiché une seule fois sur la page suivante
            rediriger($retour);  // redirection vers une autre page
        }
        $erreur = $message;
    }
}

$pageTitle = "Connexion";  // titre de l'onglet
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
        <img src="<?php echo IMG_URL; ?>champ.jpg" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
        <h2>Content de vous revoir</h2> <!-- titre de section -->
        <p>Retrouvez votre espace TERRAQ.</p> <!-- paragraphe -->
        <ul> <!-- liste -->
            <li><?php echo icon('shield', 18); ?> Compte verrouillé après <?php echo MAX_TENTATIVES; ?> erreurs</li> <!-- élément de liste -->
            <li><?php echo icon('clock', 18); ?> Déconnexion automatique après 30 min</li> <!-- élément de liste -->
            <li><?php echo icon('key', 18); ?> Chaque rôle voit ses propres accès</li> <!-- élément de liste -->
        </ul>
    </aside> <!-- fin de aside -->

    <section class="auth-main"> <!-- section « auth-main » -->
        <div class="auth-card fade-in"> <!-- bloc « auth-card » -->
            <h1>Connexion</h1> <!-- titre principal -->
            <p>Entrez l'e-mail et le mot de passe de votre compte.</p> <!-- paragraphe -->

            <?php if ($erreur): ?> <!-- affiché seulement si la condition est vraie -->
                <div class="alert alert-error" role="alert"><?php echo icon('alert', 18); ?> <?php echo e($erreur); ?></div> <!-- bloc « alert » -->
            <?php endif; ?> <!-- fin de la condition -->

            <form method="post" action="connexion.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                <input type="hidden" name="retour" value="<?php echo e($retour); ?>"> <!-- champ caché -->

                <div class="form-group"> <!-- bloc « form-group » -->
                    <label for="email">E-mail</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('mail', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="email" id="email" name="email" value="<?php echo e($email); ?>" autocomplete="username" placeholder="vous@exemple.tn" data-rules="required|email"> <!-- champ de saisie (email) -->
                    </div>
                </div>

                <div class="form-group"> <!-- bloc « form-group » -->
                    <label for="motDePasse">Mot de passe</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('lock', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="password" id="motDePasse" name="motDePasse" autocomplete="current-password" data-rules="required"> <!-- champ de saisie (password) -->
                        <button type="button" class="toggle-mdp" data-target="motDePasse" aria-label="Afficher le mot de passe" aria-pressed="false"><?php echo icon('eye', 18); ?></button> <!-- bouton -->
                    </div>
                </div>

                <div class="form-row-between"> <!-- bloc « form-row-between » -->
                    <span class="muted"><?php echo icon('shield', 14); ?> Connexion sécurisée</span> <!-- élément « muted » -->
                    <a href="mot-de-passe-oublie.php">Mot de passe oublié ?</a> <!-- lien -->
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?php echo icon('login', 18); ?> Se connecter</button> <!-- bouton d'envoi -->
            </form> <!-- fin de form -->

            <p class="auth-foot">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p> <!-- paragraphe -->

            <div class="demo-box"> <!-- bloc « demo-box » -->
                <strong>Comptes de démonstration</strong> (mot de passe : <code>Terraq@2026</code>)
                <table> <!-- tableau -->
                    <tr><td>Administrateur</td><td><code>admin@terraq.tn</code></td></tr> <!-- une ligne -->
                    <tr><td>Modérateur</td><td><code>moderateur@terraq.tn</code></td></tr> <!-- une ligne -->
                    <tr><td>Agriculteur</td><td><code>salma@terraq.tn</code></td></tr> <!-- une ligne -->
                    <tr><td>Client</td><td><code>mariem@mail.tn</code></td></tr> <!-- une ligne -->
                </table> <!-- fin de table -->
            </div>
        </div>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
