    <!-- ========== partials/header.php : barre du haut (étape 5, identique partout) ========== -->
    <header class="header"> <!-- en-tête -->
        <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar"><?php echo icon('menu', 22); ?></button> <!-- bouton -->
        <div>
            <h1>Administration</h1> <!-- titre principal -->
            <p>Module Vente &amp; E-Commerce</p> <!-- paragraphe -->
        </div>
        <!-- administrateur connecté (lu dans la session) -->
        <div class="header-user"> <!-- bloc « header-user » -->
            <span class="avatar"><?php echo e(mb_strtoupper(mb_substr($_SESSION['username'] ?? 'A', 0, 1))); ?></span> <!-- élément « avatar » -->
            <span><?php echo e($_SESSION['username'] ?? 'Administrateur'); ?></span>
        </div>
    </header> <!-- fin de header -->

    <!-- message flash (résultat de l'action précédente) -->
    <?php $f = flash(); if ($f): ?>
        <div class="toast toast-<?php echo e($f['type']); ?>" role="status"><?php echo icon($f['type'] === 'error' ? 'x' : 'check', 18); ?> <?php echo e($f['message']); ?></div> <!-- bloc « toast » -->
    <?php endif; ?> <!-- fin de la condition -->
