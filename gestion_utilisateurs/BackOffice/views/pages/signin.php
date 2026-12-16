<?php require_once __DIR__ . '/../partials/head.php'; ?>

<main class="login-page"> <!-- contenu principal de la page -->
    <div class="login-box"> <!-- bloc « login-box » -->
        <div class="logo terraq-marque"> <!-- bloc « logo » -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Utilisateurs <em>Admin</em></span>
        </div>
        <h1>Administration</h1> <!-- titre principal -->
        <p class="muted">Réservée aux administrateurs et aux modérateurs.</p> <!-- texte secondaire -->

        <?php $f = flash(); if ($f): ?><div class="alert alert-<?php echo $f['type'] === 'error' ? 'error' : 'ok'; ?>"><?php echo e($f['message']); ?></div><?php endif; ?>
        <?php if ($erreur): ?><div class="alert alert-error" role="alert"><?php echo e($erreur); ?></div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

        <form method="post" action="<?php echo url('signin'); ?>" novalidate data-validate> <!-- formulaire envoyé en POST -->
            <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="email">E-mail</label> <!-- étiquette du champ -->
                <input type="email" id="email" name="email" autocomplete="username" value="<?php echo e($email); ?>" data-rules="required|email"> <!-- champ de saisie (email) -->
            </div>
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="motDePasse">Mot de passe</label> <!-- étiquette du champ -->
                <input type="password" id="motDePasse" name="motDePasse" autocomplete="current-password" data-rules="required"> <!-- champ de saisie (password) -->
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button> <!-- bouton d'envoi -->
        </form> <!-- fin de form -->

        <p class="hint"><strong>Démo :</strong> admin@terraq.tn ou moderateur@terraq.tn — mot de passe Terraq@2026</p> <!-- paragraphe -->
        <p class="back-site"><a href="<?php echo FO_URL; ?>index.php">← Retour au site</a></p> <!-- paragraphe -->
    </div>
</main> <!-- fin de main -->

<?php require_once __DIR__ . '/../partials/scripts.php'; ?> <!-- bloc commun « scripts » -->
