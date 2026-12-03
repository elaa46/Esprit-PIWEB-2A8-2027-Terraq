<?php
// $currentPage doit être défini dans la page appelante (ex : $currentPage = 'produits';)
if (!isset($currentPage)) {
    $currentPage = '';
}

// Retourne "active" si le lien correspond à la page courante
function navActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';
}
?>
<a class="skip-link" href="#contenu">Aller au contenu</a>

<!-- Navbar Start -->
<header class="navbar" id="navbar">
    <div class="nav-inner">
        <a href="index.php" class="logo" aria-label="TERRAQ - accueil">
            <span class="logo-mark"><?php echo icon('leaf', 22); ?></span>
            <span>TERRAQ <em>Market</em></span>
        </a>

        <nav class="nav-links" id="navLinks" aria-label="Navigation principale">
            <a href="index.php" class="<?php echo navActive('index', $currentPage); ?>"><?php echo icon('home', 18); ?> Accueil</a>
            <a href="categories.php" class="<?php echo navActive('categories', $currentPage); ?>"><?php echo icon('grid', 18); ?> Catégories</a>
            <a href="produits.php" class="<?php echo navActive('produits', $currentPage); ?>"><?php echo icon('basket', 18); ?> Produits</a>
            <a href="produits.php?saison=1" class="<?php echo navActive('saison', $currentPage); ?>"><?php echo icon('sun', 18); ?> De saison</a>
        </nav>

        <div class="nav-actions">
            <form action="produits.php" method="get" class="nav-search" role="search">
                <label for="navQ" class="sr-only">Rechercher un produit</label>
                <input type="search" id="navQ" name="q" placeholder="Rechercher...">
                <button type="submit" aria-label="Rechercher"><?php echo icon('search', 18); ?></button>
            </form>
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="navLinks">
                <?php echo icon('menu', 24); ?>
            </button>
        </div>
    </div>
</header>
<!-- Navbar End -->
