        <!-- ========== header start ========== -->
        <header class="header"> <!-- en-tête -->
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar"><?php echo icon('menu', 22); ?></button> <!-- bouton -->

            <?php if (AuthController::peut('utilisateurs.voir')): ?> <!-- affiché seulement si la condition est vraie -->
                <form action="index.php" method="get" class="header-search" role="search"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
                    <input type="hidden" name="page" value="utilisateurs"> <!-- champ caché -->
                    <label for="headerQ" class="sr-only">Rechercher un utilisateur</label> <!-- étiquette du champ -->
                    <?php echo icon('search', 18); ?> <!-- valeur affichée par PHP -->
                    <input type="search" id="headerQ" name="q" placeholder="Rechercher un utilisateur..."> <!-- champ de recherche -->
                </form> <!-- fin de form -->
            <?php endif; ?> <!-- fin de la condition -->

            <div class="header-user"> <!-- bloc « header-user » -->
                <?php echo avatar($moi, 'avatar-sm'); ?> <!-- valeur affichée par PHP -->
                <div>
                    <strong><?php echo e($moi['prenom'] . ' ' . $moi['nom']); ?></strong> <!-- texte en gras -->
                    <span><?php echo e($moi['nomRole']); ?></span>
                </div>
            </div>
        </header> <!-- fin de header -->
        <!-- ========== header end ========== -->

        <?php $f = flash(); if ($f): ?>
            <div class="toast toast-<?php echo e($f['type']); ?>" role="status"><?php echo icon($f['type'] === 'error' ? 'alert' : 'check', 18); ?> <?php echo e($f['message']); ?></div> <!-- bloc « toast » -->
        <?php endif; ?> <!-- fin de la condition -->
