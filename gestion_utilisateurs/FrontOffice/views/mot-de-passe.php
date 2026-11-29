<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

AuthController::exigerConnexion();  // page protégée : il faut être connecté

$erreurs = [];  // pas d'erreur au départ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    Securite::exigerCsrf('mot-de-passe.php');  // contrôle du jeton CSRF
    $erreurs = (new AuthController())->changerMotDePasse(
        $moi['idUtilisateur'], $_POST['actuel'] ?? '', $_POST['motDePasse'] ?? '', $_POST['confirmation'] ?? ''
    );
    if (!$erreurs) {  // rien trouvé ?
        flash("Mot de passe modifié.");  // message affiché une seule fois sur la page suivante
        rediriger('profil.php');  // redirection vers une autre page
    }
}

$pageTitle = "Changer le mot de passe";  // titre de l'onglet
$currentPage = 'profil';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <div class="page-head fade-in"> <!-- bloc « page-head » -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="profil.php">Mon espace</a> / <span>Mot de passe</span></nav> <!-- navigation -->
        <h1>Changer le mot de passe</h1> <!-- titre principal -->
    </div>

    <div class="profile-grid"> <!-- bloc « profile-grid » -->
        <section class="panel fade-in"> <!-- section « panel » -->
            <form method="post" action="mot-de-passe.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->

                <div class="form-group <?php echo classeErreur('actuel', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="actuel">Mot de passe actuel</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('lock', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="password" id="actuel" name="actuel" autocomplete="current-password" data-rules="required"> <!-- champ de saisie (password) -->
                        <button type="button" class="toggle-mdp" data-target="actuel" aria-label="Afficher le mot de passe" aria-pressed="false"><?php echo icon('eye', 18); ?></button> <!-- bouton -->
                    </div>
                    <?php echo erreurChamp('actuel', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="form-group <?php echo classeErreur('motDePasse', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="motDePasse">Nouveau mot de passe</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('key', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="password" id="motDePasse" name="motDePasse" autocomplete="new-password" data-rules="required|motdepasse" data-strength="jauge"> <!-- champ de saisie (password) -->
                        <button type="button" class="toggle-mdp" data-target="motDePasse" aria-label="Afficher le mot de passe" aria-pressed="false"><?php echo icon('eye', 18); ?></button> <!-- bouton -->
                    </div>
                    <div class="strength" id="jauge" aria-live="polite"><div class="strength-bars"><span></span><span></span><span></span><span></span></div><span class="strength-text"></span></div> <!-- bloc « strength » -->
                    <?php echo erreurChamp('motDePasse', $erreurs) ?: '<p class="helper">8 caractères, une majuscule, une minuscule et un chiffre.</p>'; ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="form-group <?php echo classeErreur('confirmation', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="confirmation">Confirmer le nouveau mot de passe</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('key', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" data-rules="required|same:motDePasse"> <!-- champ de saisie (password) -->
                    </div>
                    <?php echo erreurChamp('confirmation', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="hero-actions"> <!-- bloc « hero-actions » -->
                    <button type="submit" class="btn btn-primary"><?php echo icon('check', 18); ?> Changer le mot de passe</button> <!-- bouton d'envoi -->
                    <a href="profil.php" class="btn btn-ghost">Annuler</a> <!-- lien en forme de bouton -->
                </div>
            </form> <!-- fin de form -->
        </section> <!-- fin de section -->

        <aside class="panel fade-in" style="--i:1"> <!-- colonne latérale -->
            <h2 style="margin-bottom:12px">Un bon mot de passe</h2> <!-- titre de section -->
            <ul class="muted" style="padding-left:18px; display:grid; gap:6px"> <!-- liste -->
                <li>Au moins 8 caractères</li> <!-- élément de liste -->
                <li>Mélangez majuscules, minuscules et chiffres</li> <!-- élément de liste -->
                <li>Ajoutez un symbole pour le rendre excellent</li> <!-- élément de liste -->
                <li>Ne réutilisez pas celui d'un autre site</li> <!-- élément de liste -->
            </ul>
        </aside> <!-- fin de aside -->
    </div>

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
