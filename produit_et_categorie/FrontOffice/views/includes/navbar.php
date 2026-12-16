<?php
// =========================================================
// includes/navbar.php : barre de navigation (Étape 5 de l'atelier)
// Partie dynamique : la classe "active" est mise sur le lien de la page courante
// La page appelante définit $currentPage avant l'inclusion (ex : $currentPage = 'produits';)
// =========================================================
require_once __DIR__ . '/../../controllers/AuthController.php';       // pour savoir si quelqu'un est connecté

if (!isset($currentPage)) {                                           // sécurité : variable absente
    $currentPage = '';                                                // aucun lien actif
}

// Renvoie "active" si le lien correspond à la page courante
if (!function_exists('navActive')) {                                  // évite de déclarer la fonction deux fois
    function navActive($page, $currentPage)
    {
        return $page === $currentPage ? 'active' : '';                // classe CSS ou rien
    }
}
?>
<a class="skip-link" href="#contenu">Aller au contenu</a> <!-- lien d'accessibilité (clavier) -->
<?php require_once __DIR__ . '/../../../../assets/terraq.php'; terraqBarre('produit_et_categorie'); ?> <!-- intégration : barre commune vers tous les modules -->

<!-- Navbar Start -->
<header class="navbar" id="navbar"> <!-- en-tête -->
    <div class="nav-inner"> <!-- bloc « nav-inner » -->
        <!-- logo -->
        <a href="<?php echo FO_URL; ?>index.php" class="logo terraq-marque" aria-label="Catalogue TERRAQ - accueil"> <!-- lien -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Catalogue</span>
        </a>

        <!-- liens principaux (FO_URL = adresse absolue des pages du FrontOffice) -->
        <nav class="nav-links" id="navLinks" aria-label="Navigation principale"> <!-- navigation -->
            <a href="<?php echo FO_URL; ?>index.php" class="<?php echo navActive('index', $currentPage); ?>"><?php echo icon('home', 18); ?> Accueil</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>categories.php" class="<?php echo navActive('categories', $currentPage); ?>"><?php echo icon('grid', 18); ?> Catégories</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>produits.php" class="<?php echo navActive('produits', $currentPage); ?>"><?php echo icon('basket', 18); ?> Produits</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>produits.php?saison=1" class="<?php echo navActive('saison', $currentPage); ?>"><?php echo icon('sun', 18); ?> De saison</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>favoris.php" class="<?php echo navActive('favoris', $currentPage); ?>"><?php echo icon('star', 18); ?> Favoris (<?php echo count($_SESSION['favoris'] ?? []); ?>)</a> <!-- fonctionnalité avancée -->

            <?php if (AuthController::hasRole('admin')): ?> <!-- affiché seulement si la condition est vraie -->
                <!-- admin connecté : lien vers le BackOffice -->
                <a href="<?php echo BO_URL; ?>"><?php echo icon('grid', 18); ?> Administration</a> <!-- lien -->
                <a href="<?php echo FO_URL; ?>deconnexion.php"><?php echo icon('x', 18); ?> Déconnexion</a> <!-- lien -->
            <?php elseif (AuthController::isAuthenticated()): ?> <!-- sinon, si... -->
                <!-- utilisateur simple connecté -->
                <a href="<?php echo FO_URL; ?>mon-espace.php" class="<?php echo navActive('mon-espace', $currentPage); ?>"><?php echo icon('leaf', 18); ?> <?php echo e($_SESSION['username']); ?></a> <!-- lien -->
                <a href="<?php echo FO_URL; ?>deconnexion.php"><?php echo icon('x', 18); ?> Déconnexion</a> <!-- lien -->
            <?php else: ?> <!-- sinon -->
                <!-- visiteur : connexion / inscription -->
                <a href="<?php echo FO_URL; ?>connexion.php" class="<?php echo navActive('connexion', $currentPage); ?>"><?php echo icon('arrow', 18); ?> Connexion</a> <!-- lien -->
            <?php endif; ?> <!-- fin de la condition -->
        </nav> <!-- fin de nav -->

        <div class="nav-actions"> <!-- bloc « nav-actions » -->
            <!-- recherche rapide (GET : la recherche apparaît dans l'adresse) -->
            <form action="<?php echo FO_URL; ?>produits.php" method="get" class="nav-search" role="search">
                <label for="navQ" class="sr-only">Rechercher un produit</label> <!-- étiquette du champ -->
                <input type="search" id="navQ" name="q" placeholder="Rechercher..."> <!-- champ de recherche -->
                <button type="submit" aria-label="Rechercher"><?php echo icon('search', 18); ?></button> <!-- bouton d'envoi -->
            </form> <!-- fin de form -->
            <!-- bouton du menu sur téléphone -->
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="navLinks"> <!-- bouton -->
                <?php echo icon('menu', 24); ?> <!-- valeur affichée par PHP -->
            </button>
        </div>
    </div>
</header> <!-- fin de header -->
<!-- Navbar End -->
