<?php
// ========== partials/sidebar.php : menu latéral (étape 4) ==========
// Partie dynamique : isActive() compare chaque lien avec $currentPage (envoyé par le contrôleur)
$currentPage = $currentPage ?? 'dashboard';                           // valeur par défaut
?>
    <aside class="sidebar" id="sidebar"> <!-- colonne latérale -->
        <!-- logo -->
        <a href="<?php echo url('dashboard'); ?>" class="logo terraq-marque terraq-marque--clair"> <!-- lien -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Boutique <em>Admin</em></span>
        </a>
        <?php require_once __DIR__ . '/../../../../config/terraq.php'; terraqLienPortail(); ?> <!-- intégration : retour au portail -->

        <nav aria-label="Menu administration"> <!-- navigation -->
            <ul> <!-- liste -->
                <li><a href="<?php echo url('dashboard'); ?>" class="<?php echo isActive('dashboard', $currentPage); ?>"><?php echo icon('dashboard', 20); ?> Tableau de bord</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('ventes'); ?>" class="<?php echo isActive('ventes', $currentPage); ?>"><?php echo icon('chart', 20); ?> Ventes</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('commandes'); ?>" class="<?php echo isActive('commandes', $currentPage); ?>"><?php echo icon('receipt', 20); ?> Commandes</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('produits'); ?>" class="<?php echo isActive('produits', $currentPage); ?>"><?php echo icon('package', 20); ?> Offres</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('commande-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouvelle commande</a></li> <!-- élément de liste -->
                <li><a href="<?php echo url('vente-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouvelle vente</a></li> <!-- élément de liste -->
            </ul>
        </nav> <!-- fin de nav -->

        <!-- bas du menu : site public + déconnexion -->
        <div class="sidebar-bottom"> <!-- bloc « sidebar-bottom » -->
            <a href="<?php echo FO_URL; ?>home.php" target="_blank"><?php echo icon('store', 20); ?> Voir le site</a> <!-- lien -->
            <a href="<?php echo url('logout'); ?>"><?php echo icon('logout', 20); ?> Déconnexion</a> <!-- lien -->
        </div>
    </aside> <!-- fin de aside -->
