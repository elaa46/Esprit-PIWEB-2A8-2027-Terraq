        <!-- ========== header start (identique sur toutes les pages) ========== -->
        <header class="header"> <!-- en-tête -->
            <!-- bouton du menu sur téléphone -->
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar"><?php echo icon('menu', 22); ?></button> <!-- bouton -->

            <!-- recherche rapide : envoie vers la liste des produits -->
            <form action="index.php" method="get" class="header-search" role="search"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
                <input type="hidden" name="page" value="produits"> <!-- champ caché -->
                <label for="headerQ" class="sr-only">Rechercher un produit</label> <!-- étiquette du champ -->
                <?php echo icon('search', 18); ?> <!-- valeur affichée par PHP -->
                <input type="search" id="headerQ" name="q" placeholder="Rechercher un produit..."> <!-- champ de recherche -->
            </form> <!-- fin de form -->

            <!-- administrateur connecté (lu dans la session) -->
            <div class="header-user"> <!-- bloc « header-user » -->
                <span class="avatar"><?php echo e(mb_strtoupper(mb_substr($_SESSION['username'] ?? 'A', 0, 1))); ?></span> <!-- élément « avatar » -->
                <div>
                    <strong><?php echo e($_SESSION['username'] ?? 'Administrateur'); ?></strong> <!-- texte en gras -->
                    <span>Administrateur</span>
                </div>
            </div>
        </header> <!-- fin de header -->
        <!-- ========== header end ========== -->

        <!-- message flash (succès ou erreur de l'action précédente) -->
        <?php $f = flash(); if ($f): ?>
            <div class="toast toast-<?php echo e($f['type']); ?>" role="status"><?php echo icon($f['type'] === 'error' ? 'x' : 'check', 18); ?> <?php echo e($f['message']); ?></div> <!-- bloc « toast » -->
        <?php endif; ?> <!-- fin de la condition -->
