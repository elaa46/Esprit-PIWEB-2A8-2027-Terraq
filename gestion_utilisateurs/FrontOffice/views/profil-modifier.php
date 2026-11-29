<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

// Il faut être connecté ET avoir la permission de modifier son profil
AuthController::exigerPermission('profil.modifier');  // vérifie que le rôle a cette permission

$utilisateurC = new UtilisateurController();  // nouvel objet UtilisateurController
$d = [
    'nom' => $moi['nom'], 'prenom' => $moi['prenom'], 'email' => $moi['email'],
    'telephone' => $moi['telephone'] ?? '', 'ville' => $moi['ville'] ?? '', 'bio' => $moi['bio'] ?? '',
];
$erreurs = [];  // pas d'erreur au départ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    Securite::exigerCsrf('profil-modifier.php');  // contrôle du jeton CSRF

    // Supprimer la photo
    if (isset($_POST['supprimerPhoto'])) {
        if ($moi['avatar'] && is_file(AVATAR_DIR . $moi['avatar'])) unlink(AVATAR_DIR . $moi['avatar']);
        $utilisateurC->modifierAvatar($moi['idUtilisateur'], null);
        flash("Photo supprimée.");  // message affiché une seule fois sur la page suivante
        rediriger('profil-modifier.php');  // redirection vers une autre page
    }

    foreach ($d as $cle => $v) {  // on parcourt chaque élément de $d
        $d[$cle] = trim($_POST[$cle] ?? '');
    }
    // le rôle et le statut ne changent pas : l'utilisateur ne peut pas se donner plus de droits
    $u = new Utilisateur($moi['idRole'], $d['nom'], $d['prenom'], $d['email'], '', $d['telephone'], $d['ville'],
                         $d['bio'], $moi['statut'], $moi['idUtilisateur']);
    $erreurs = (new UtilisateurController())->validerUtilisateur($u, false);
    if (empty($erreurs['email']) && $utilisateurC->emailExiste($d['email'], $moi['idUtilisateur'])) {
        $erreurs['email'] = "Cet e-mail est déjà utilisé par un autre compte.";  // message d'erreur du champ « email »
    }

    [$photo, $erreurPhoto] = $utilisateurC->uploadAvatar($_FILES['avatar'] ?? []);
    if ($erreurPhoto) $erreurs['avatar'] = $erreurPhoto;

    if (!$erreurs) {  // rien trouvé ?
        $utilisateurC->modifier($u);
        if ($photo) {
            if ($moi['avatar'] && is_file(AVATAR_DIR . $moi['avatar'])) unlink(AVATAR_DIR . $moi['avatar']);
            $utilisateurC->modifierAvatar($moi['idUtilisateur'], $photo);
        }
        flash("Profil mis à jour.");  // message affiché une seule fois sur la page suivante
        rediriger('profil.php');  // redirection vers une autre page
    } elseif ($photo) {  // sinon, si...
        unlink(AVATAR_DIR . $photo);   // formulaire refusé : on ne garde pas la photo envoyée
    }
}

$pageTitle = "Modifier mon profil";  // titre de l'onglet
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
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="profil.php">Mon espace</a> / <span>Modifier mon profil</span></nav> <!-- navigation -->
        <h1>Modifier mon profil</h1> <!-- titre principal -->
    </div>

    <div class="profile-grid"> <!-- bloc « profile-grid » -->
        <section class="panel fade-in"> <!-- section « panel » -->
            <?php if ($erreurs): ?><div class="alert alert-error" role="alert"><?php echo icon('alert', 18); ?> Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

            <form method="post" action="profil-modifier.php" enctype="multipart/form-data" novalidate data-validate> <!-- formulaire envoyé en POST -->
                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->

                <div class="form-group <?php echo classeErreur('avatar', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="avatar">Photo de profil</label> <!-- étiquette du champ -->
                    <div class="avatar-edit"> <!-- bloc « avatar-edit » -->
                        <span id="apercuAvatar"><?php echo avatar($moi, 'avatar-xl'); ?></span>
                        <div>
                            <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-rules="image" data-preview="apercuAvatar"> <!-- champ de saisie (file) -->
                            <p class="helper">JPG, PNG ou WEBP, 1 Mo maximum.</p> <!-- paragraphe -->
                        </div>
                    </div>
                    <?php echo erreurChamp('avatar', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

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
                    <input type="email" id="email" name="email" value="<?php echo e($d['email']); ?>" autocomplete="email" data-rules="required|email|max:120"> <!-- champ de saisie (email) -->
                    <?php echo erreurChamp('email', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="form-row"> <!-- bloc « form-row » -->
                    <div class="form-group <?php echo classeErreur('telephone', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="telephone">Téléphone</label> <!-- étiquette du champ -->
                        <input type="tel" id="telephone" name="telephone" value="<?php echo e($d['telephone']); ?>" autocomplete="tel" inputmode="numeric" placeholder="22 123 456" data-rules="telephone"> <!-- champ de saisie (tel) -->
                        <?php echo erreurChamp('telephone', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>
                    <div class="form-group <?php echo classeErreur('ville', $erreurs); ?>"> <!-- bloc « form-group » -->
                        <label for="ville">Ville</label> <!-- étiquette du champ -->
                        <select id="ville" name="ville"> <!-- liste déroulante -->
                            <option value="">-- Choisir --</option> <!-- choix de la liste -->
                            <?php foreach (UtilisateurController::villes() as $v): ?>
                                <option <?php echo $d['ville'] === $v ? 'selected' : ''; ?>><?php echo $v; ?></option> <!-- choix de la liste -->
                            <?php endforeach; ?> <!-- fin de la boucle -->
                        </select>
                        <?php echo erreurChamp('ville', $erreurs); ?> <!-- valeur affichée par PHP -->
                    </div>
                </div>

                <div class="form-group <?php echo classeErreur('bio', $erreurs); ?>"> <!-- bloc « form-group » -->
                    <label for="bio">À propos de moi</label> <!-- étiquette du champ -->
                    <textarea id="bio" name="bio" placeholder="Ex : Oléiculteur à Sfax depuis 20 ans." data-rules="max:255"><?php echo e($d['bio']); ?></textarea> <!-- zone de texte -->
                    <?php echo erreurChamp('bio', $erreurs) ?: '<p class="helper">255 caractères maximum.</p>'; ?> <!-- valeur affichée par PHP -->
                </div>

                <div class="hero-actions"> <!-- bloc « hero-actions » -->
                    <button type="submit" class="btn btn-primary"><?php echo icon('check', 18); ?> Enregistrer</button> <!-- bouton d'envoi -->
                    <a href="profil.php" class="btn btn-ghost">Annuler</a> <!-- lien en forme de bouton -->
                </div>
            </form> <!-- fin de form -->

            <?php if ($moi['avatar']): ?> <!-- affiché seulement si la condition est vraie -->
                <form method="post" action="profil-modifier.php" style="margin-top:12px"> <!-- formulaire envoyé en POST -->
                    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                    <button type="submit" name="supprimerPhoto" value="1" class="btn btn-danger btn-sm"><?php echo icon('trash', 16); ?> Supprimer ma photo</button> <!-- bouton d'envoi -->
                </form> <!-- fin de form -->
            <?php endif; ?> <!-- fin de la condition -->
        </section> <!-- fin de section -->

        <aside class="panel fade-in" style="--i:1"> <!-- colonne latérale -->
            <h2 style="margin-bottom:12px">Ce que vous ne pouvez pas changer</h2> <!-- titre de section -->
            <p class="muted">Votre rôle (<?php echo e($moi['nomRole']); ?>) et le statut de votre compte sont gérés par l'équipe TERRAQ. Pour un changement, écrivez à contact@terraq.tn.</p> <!-- texte secondaire -->
        </aside> <!-- fin de aside -->
    </div>

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
