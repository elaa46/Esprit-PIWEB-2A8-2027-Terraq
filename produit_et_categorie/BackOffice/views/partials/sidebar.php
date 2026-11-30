<?php
// $currentPage est fourni par le Controller (voir controllers/Controller.php)
$currentPage = $currentPage ?? 'dashboard';
?>
    <!-- ======== sidebar-nav start =========== -->
    <aside class="sidebar" id="sidebar">
        <a href="<?php echo url('dashboard'); ?>" class="logo">
            <span class="logo-mark"><?php echo icon('leaf', 20); ?></span>
            <span>TERRAQ <em>Admin</em></span>
        </a>

        <nav aria-label="Menu administration">
            <p class="nav-title">Général</p>
            <ul>
                <li><a href="<?php echo url('dashboard'); ?>" class="<?php echo isActive('dashboard', $currentPage); ?>"><?php echo icon('dashboard', 20); ?> Tableau de bord</a></li>
            </ul>

            <p class="nav-title">Catalogue</p>
            <ul>
                <li><a href="<?php echo url('categories'); ?>" class="<?php echo isActive('categories', $currentPage); ?>"><?php echo icon('grid', 20); ?> Catégories</a></li>
                <li><a href="<?php echo url('produits'); ?>" class="<?php echo isActive('produits', $currentPage); ?>"><?php echo icon('basket', 20); ?> Produits</a></li>
            </ul>

            <p class="nav-title">Ajout rapide</p>
            <ul>
                <li><a href="<?php echo url('categorie-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouvelle catégorie</a></li>
                <li><a href="<?php echo url('produit-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouveau produit</a></li>
            </ul>
        </nav>

        <div class="sidebar-bottom">
            <a href="<?php echo BASE_URL; ?>/FrontOffice/views/index.php" target="_blank"><?php echo icon('store', 20); ?> Voir le site</a>
            <a href="<?php echo url('logout'); ?>"><?php echo icon('logout', 20); ?> Déconnexion</a>
        </div>
    </aside>
