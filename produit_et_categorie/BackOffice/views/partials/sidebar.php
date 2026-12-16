<?php
// $currentPage est fourni par le Controller (voir controllers/Controller.php)
$currentPage = $currentPage ?? 'dashboard';  // page courante (lien actif du menu)
?>
    <!-- ======== sidebar-nav start =========== -->
    <aside class="sidebar" id="sidebar"> <!-- colonne latérale -->
        <a href="<?php echo url('dashboard'); ?>" class="logo terraq-marque terraq-marque--clair"> <!-- lien -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Catalogue <em>Admin</em></span>
        </a>
        <?php require_once __DIR__ . '/../../../../assets/terraq.php'; terraqLienPortail(); ?> <!-- intégration : retour au portail -->

        <nav aria-label="Menu administration"> <!-- navigation -->
            <p class="nav-title">Général</p> <!-- paragraphe -->
            <ul> <!-- liste -->
                <li><a href="<?php echo url('dashboard'); ?>" class="<?php echo isActive('dashboard', $currentPage); ?>"><?php echo icon('dashboard', 20); ?> Tableau de bord</a></li> <!-- élément de liste -->
            </ul>

            <p class="nav-title">Catalogue</p> <!-- paragraphe -->
            <ul> <!-- liste -->
                <li><a href="<?php echo url('categories'); ?>" class="<?php echo isActive('categories', $currentPage); ?>"><?php echo icon('grid', 20); ?> Catégories</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('produits'); ?>" class="<?php echo isActive('produits', $currentPage); ?>"><?php echo icon('basket', 20); ?> Produits</a></li> <!-- élément de liste -->
            </ul>

            <p class="nav-title">Ajout rapide</p> <!-- paragraphe -->
            <ul> <!-- liste -->
                <li><a href="<?php echo url('categorie-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouvelle catégorie</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('produit-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouveau produit</a></li> <!-- élément de liste -->
            </ul>
        </nav> <!-- fin de nav -->

        <div class="sidebar-bottom"> <!-- bloc « sidebar-bottom » -->
            <a href="<?php echo BASE_URL; ?>/FrontOffice/views/index.php" target="_blank"><?php echo icon('store', 20); ?> Voir le site</a> <!-- lien -->
            <a href="<?php echo url('logout'); ?>"><?php echo icon('logout', 20); ?> Déconnexion</a> <!-- lien -->
        </div>
    </aside> <!-- fin de aside -->
