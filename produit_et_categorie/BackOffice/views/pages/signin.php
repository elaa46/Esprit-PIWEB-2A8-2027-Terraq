<?php require_once __DIR__ . '/../partials/head.php'; ?>

<main class="login-page">
    <div class="login-box">
        <div class="logo">
            <span class="logo-mark"><?php echo icon('leaf', 20); ?></span>
            <span>TERRAQ <em>Admin</em></span>
        </div>
        <h1>Connexion</h1>
        <p class="muted">Gestion des produits et des catégories.</p>

        <?php $f = flash(); if ($f): ?><div class="alert alert-<?php echo $f['type'] === 'error' ? 'error' : 'ok'; ?>"><?php echo e($f['message']); ?></div><?php endif; ?>
        <?php if ($erreur): ?><div class="alert alert-error" role="alert"><?php echo e($erreur); ?></div><?php endif; ?>

        <form method="post" action="index.php?page=signin" novalidate data-validate>
            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" autocomplete="username" value="<?php echo e($email); ?>" data-rules="required|email">
            </div>
            <div class="form-group">
                <label for="motDePasse">Mot de passe</label>
                <input type="password" id="motDePasse" name="motDePasse" autocomplete="current-password" data-rules="required">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <p class="hint"><strong>Démo :</strong> admin@terraq.tn / admin123</p>
        <p class="back-site"><a href="<?php echo BASE_URL; ?>/FrontOffice/views/index.php">← Retour au catalogue</a></p>
    </div>
</main>

<?php require_once __DIR__ . '/../partials/scripts.php'; ?>
