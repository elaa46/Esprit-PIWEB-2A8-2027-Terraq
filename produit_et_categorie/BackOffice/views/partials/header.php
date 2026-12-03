        <!-- ========== header start ========== -->
        <header class="header">
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar"><?php echo icon('menu', 22); ?></button>

            <form action="index.php" method="get" class="header-search" role="search">
                <input type="hidden" name="page" value="produits">
                <label for="headerQ" class="sr-only">Rechercher un produit</label>
                <?php echo icon('search', 18); ?>
                <input type="search" id="headerQ" name="q" placeholder="Rechercher un produit...">
            </form>

            <div class="header-user">
                <span class="avatar">A</span>
                <div>
                    <strong>Administrateur</strong>
                    <span>admin@terraq.tn</span>
                </div>
            </div>
        </header>
        <!-- ========== header end ========== -->

        <?php $f = flash(); if ($f): ?>
            <div class="toast toast-<?php echo e($f['type']); ?>" role="status"><?php echo icon($f['type'] === 'error' ? 'x' : 'check', 18); ?> <?php echo e($f['message']); ?></div>
        <?php endif; ?>
