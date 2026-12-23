<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

if ($moi) {
    rediriger('profil.php');   // déjà connecté
}

$d = [
    'typeCompte' => in_array($_GET['type'] ?? '', ['AGRICULTEUR', 'CLIENT']) ? $_GET['type'] : 'CLIENT',
    'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'ville' => '',
];
$erreurs = [];  // pas d'erreur au départ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    Securite::exigerCsrf('inscription.php');  // contrôle du jeton CSRF
    foreach ($d as $cle => $v) {  // on parcourt chaque élément de $d
        $d[$cle] = trim($_POST[$cle] ?? '');
    }
    $donnees = $d + [
        'motDePasse' => $_POST['motDePasse'] ?? '',
        'confirmation' => $_POST['confirmation'] ?? '',
        'conditions' => $_POST['conditions'] ?? '',
    ];

    [$ok, $erreurs, $statut] = (new AuthController())->inscrire($donnees);
    if ($ok) {
        if ($statut === 'en_attente') {
            flash("Compte agriculteur créé ! Un modérateur va le valider, vous pourrez ensuite vous connecter.");  // message affiché une seule fois sur la page suivante
        } else {  // sinon
            flash("Compte créé ! Connectez-vous avec votre e-mail.");  // message affiché une seule fois sur la page suivante
        }
        rediriger('connexion.php?email=' . urlencode($d['email']));  // redirection vers une autre page
    }
}

$types = [
    'CLIENT'      => ['Client', "J'achète des produits", 'basket', '#0E7490'],
    'AGRICULTEUR' => ['Agriculteur', 'Je vends ma récolte', 'sprout', '#A16207'],
];

$pageTitle = "Créer un compte";  // titre de l'onglet
$currentPage = 'inscription';  // page courante (lien actif du menu)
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
        <h2>Rejoignez les fermes de TERRAQ</h2> <!-- titre de section -->
        <p>Deux minutes suffisent pour créer votre compte.</p> <!-- paragraphe -->
        <ul> <!-- liste -->
            <li><?php echo icon('check', 18); ?> Gratuit pour les agriculteurs et les clients</li> <!-- élément de liste -->
            <li><?php echo icon('check', 18); ?> Comptes agriculteurs vérifiés par un modérateur</li> <!-- élément de liste -->
            <li><?php echo icon('check', 18); ?> Mot de passe chiffré, jamais visible</li> <!-- élément de liste -->
        </ul>
    </aside> <!-- fin de aside -->

    <section class="auth-main"> <!-- section « auth-main » -->
        <div class="auth-card fade-in"> <!-- bloc « auth-card » -->
            <h1>Créer un compte</h1> <!-- titre principal -->
            <p>Tous les champs sont obligatoires, sauf le téléphone et la ville.</p> <!-- paragraphe -->

            <?php if ($erreurs): ?> <!-- affiché seulement si la condition est vraie -->
                <div class="alert alert-error" role="alert"><?php echo icon('alert', 18); ?> Merci de corriger les champs indiqués.</div> <!-- bloc « alert » -->
            <?php endif; ?> <!-- fin de la condition -->

            <form method="post" action="inscription.php" novalidate data-validate> <!-- formulaire envoyé en POST -->
                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->

                <div class="form-group <?php echo classeErreur('typeCompte', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label>Je suis</label> <!-- étiquette du champ -->
                    <div class="type-cards"> <!-- bloc « type-cards » -->
                        <?php foreach ($types as $code => [$nom, $texte, $ic, $couleur]): ?> <!-- boucle : un passage par élément de $types -->
                            <label class="type-card" style="--role: <?php echo $couleur; ?>"> <!-- étiquette du champ -->
                                <input type="radio" name="typeCompte" value="<?php echo $code; ?>" <?php echo $d['typeCompte'] === $code ? 'checked' : ''; ?>> <!-- champ de saisie (radio) -->
                                <span class="ic"><?php echo icon($ic, 22); ?></span> <!-- élément « ic » -->
                                <span><strong><?php echo $nom; ?></strong><small><?php echo $texte; ?></small></span>
                            </label>
                        <?php endforeach; ?> <!-- fin de la boucle -->
                    </div>
                    <?php echo erreurChamp('typeCompte', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <p class="note" id="noteAgriculteur" <?php echo $d['typeCompte'] === 'AGRICULTEUR' ? '' : 'hidden'; ?>> <!-- paragraphe -->
                    <?php echo icon('clock', 18); ?> Les comptes agriculteurs sont vérifiés par un modérateur avant la première connexion.
                </p>

                <div class="form-row"> <!-- bloc « form-row » -->
                    <div class="form-group <?php echo classeErreur('prenom', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="prenom">Prénom</label> <!-- étiquette du champ -->
                        <input type="text" id="prenom" name="prenom" value="<?php echo e($d['prenom']); ?>" autocomplete="given-name" data-rules="required|nom"> <!-- champ de saisie (text) -->
                        <?php echo erreurChamp('prenom', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>
                    <div class="form-group <?php echo classeErreur('nom', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="nom">Nom</label> <!-- étiquette du champ -->
                        <input type="text" id="nom" name="nom" value="<?php echo e($d['nom']); ?>" autocomplete="family-name" data-rules="required|nom"> <!-- champ de saisie (text) -->
                        <?php echo erreurChamp('nom', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>
                </div>

                <div class="form-group <?php echo classeErreur('email', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="email">E-mail</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('mail', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="email" id="email" name="email" value="<?php echo e($d['email']); ?>" autocomplete="email" placeholder="vous@exemple.tn" data-rules="required|email|max:120"> <!-- champ de saisie (email) -->
                    </div>
                    <?php echo erreurChamp('email', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="form-row"> <!-- bloc « form-row » -->
                    <div class="form-group <?php echo classeErreur('telephone', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="telephone">Téléphone <span class="muted">(optionnel)</span></label> <!-- étiquette du champ -->
                        <input type="tel" id="telephone" name="telephone" value="<?php echo e($d['telephone']); ?>" autocomplete="tel" inputmode="numeric" placeholder="22 123 456" data-rules="telephone"> <!-- champ de saisie (tel) -->
                        <?php echo erreurChamp('telephone', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>
                    <div class="form-group <?php echo classeErreur('ville', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="ville">Ville <span class="muted">(optionnel)</span></label> <!-- étiquette du champ -->
                        <select id="ville" name="ville"> <!-- liste déroulante -->
                            <option value="">-- Choisir --</option> <!-- choix de la liste -->
                            <?php foreach (UtilisateurController::villes() as $v): ?>
                                <option <?php echo $d['ville'] === $v ? 'selected' : ''; ?>><?php echo $v; ?></option> <!-- choix de la liste -->
                            <?php endforeach; ?> <!-- fin de la boucle -->
                        </select>
                        <?php echo erreurChamp('ville', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>
                </div>

                <div class="form-group <?php echo classeErreur('motDePasse', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="motDePasse">Mot de passe</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('lock', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="password" id="motDePasse" name="motDePasse" autocomplete="new-password" data-rules="required|motdepasse" data-strength="jauge"> <!-- champ de saisie (password) -->
                        <button type="button" class="toggle-mdp" data-target="motDePasse" aria-label="Afficher le mot de passe" aria-pressed="false"><?php echo icon('eye', 18); ?></button> <!-- bouton -->
                    </div>
                    <div class="strength" id="jauge" aria-live="polite"><div class="strength-bars"><span></span><span></span><span></span><span></span></div><span class="strength-text"></span></div> <!-- bloc « strength » -->
                    <?php echo erreurChamp('motDePasse', $erreurs) ?: '<p class="helper">8 caractères minimum, avec une majuscule, une minuscule et un chiffre.</p>'; ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="form-group <?php echo classeErreur('confirmation', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="confirmation">Confirmer le mot de passe</label> <!-- étiquette du champ -->
                    <div class="input-icon"> <!-- bloc « input-icon » -->
                        <?php echo icon('lock', 18); ?> <!-- valeur affichée par PHP -->
                        <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" data-rules="required|same:motDePasse"> <!-- champ de saisie (password) -->
                    </div>
                    <?php echo erreurChamp('confirmation', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="form-group <?php echo classeErreur('conditions', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label class="checkbox"><input type="checkbox" name="conditions" value="1" data-rules="checked"> J'accepte les conditions d'utilisation de TERRAQ</label> <!-- étiquette du champ -->
                    <?php echo erreurChamp('conditions', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?php echo icon('sprout', 18); ?> Créer mon compte</button> <!-- bouton d'envoi -->
            </form> <!-- fin de form -->

            <p class="auth-foot">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p> <!-- paragraphe -->
        </div>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
