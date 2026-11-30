<?php
// Les catégories du footer viennent de la base (une seule requête)
$categoriesFooter = (new CategorieController())->listerCategories();
?>
<!-- Footer Start -->
<footer class="footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="index.php" class="logo logo-light">
                <span class="logo-mark"><?php echo icon('leaf', 22); ?></span>
                <span>TERRAQ <em>Market</em></span>
            </a>
            <p>Le catalogue des produits de nos fermes tunisiennes, classés par catégorie et par saison.</p>
        </div>

        <div>
            <h4>Catégories</h4>
            <?php foreach (array_slice($categoriesFooter, 0, 4) as $c): ?>
                <a href="categorie.php?id=<?php echo $c['idCategorie']; ?>"><?php echo e($c['nom']); ?></a>
            <?php endforeach; ?>
            <a href="categories.php">Toutes les catégories →</a>
        </div>

        <div>
            <h4>Catalogue</h4>
            <a href="produits.php">Tous les produits</a>
            <a href="produits.php?saison=1">Produits de saison</a>
            <a href="produits.php?bio=1">Produits bio</a>
            <a href="<?php echo BASE_URL; ?>/BackOffice/index.php?page=dashboard">Administration</a>
        </div>

        <div>
            <h4>Contact</h4>
            <p><?php echo icon('pin', 16); ?> Esprit, Ariana – Tunisie</p>
            <p><?php echo icon('mail', 16); ?> contact@terraq.tn</p>
        </div>
    </div>
    <p class="footer-copy">© <?php echo date('Y'); ?> TERRAQ · Module Produits &amp; Catégories · Projet Technologies Web – Esprit</p>
</footer>
<!-- Footer End -->

<!-- Back to Top -->
<a href="#" class="back-to-top" id="backToTop" aria-label="Revenir en haut"><?php echo icon('up', 22); ?></a>

<?php $f = flash(); if ($f): ?>
    <div class="toast toast-<?php echo e($f['type']); ?> show" role="status" data-auto-hide>
        <?php echo icon($f['type'] === 'error' ? 'x' : 'check', 18); ?> <span><?php echo e($f['message']); ?></span>
    </div>
<?php endif; ?>
