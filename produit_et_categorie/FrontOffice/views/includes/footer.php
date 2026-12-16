<?php
// =========================================================
// includes/footer.php : pied de page + bouton "retour en haut" (Étape 6 de l'atelier)
// =========================================================
$categoriesFooter = (new CategorieController())->listerCategories(); // les catégories viennent de la base (une seule requête)
?>
<!-- Footer Start -->
<footer class="footer"> <!-- pied -->
    <div class="footer-inner"> <!-- bloc « footer-inner » -->
        <!-- présentation -->
        <div class="footer-brand"> <!-- bloc « footer-brand » -->
            <a href="<?php echo FO_URL; ?>index.php" class="logo logo-light terraq-marque terraq-marque--clair"> <!-- lien -->
                <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
                <span>TERRAQ · Catalogue</span>
            </a>
            <p>Le catalogue des produits de nos fermes tunisiennes, classés par catégorie et par saison.</p> <!-- paragraphe -->
        </div>

        <!-- 4 premières catégories -->
        <div>
            <h4>Catégories</h4>
            <?php foreach (array_slice($categoriesFooter, 0, 4) as $c): ?>
                <a href="<?php echo FO_URL; ?>categorie.php?id=<?php echo (int) $c['idCategorie']; ?>"><?php echo e($c['nom']); ?></a> <!-- lien -->
            <?php endforeach; ?> <!-- fin de la boucle -->
            <a href="<?php echo FO_URL; ?>categories.php">Toutes les catégories →</a> <!-- lien -->
        </div>

        <!-- liens du catalogue -->
        <div>
            <h4>Catalogue</h4>
            <a href="<?php echo FO_URL; ?>produits.php">Tous les produits</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>produits.php?saison=1">Produits de saison</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>produits.php?bio=1">Produits bio</a> <!-- lien -->
            <a href="<?php echo BO_URL; ?>?page=signin">Administration</a> <!-- lien -->
        </div>

        <!-- contact -->
        <div>
            <h4>Contact</h4>
            <p><?php echo icon('pin', 16); ?> Esprit, Ariana – Tunisie</p> <!-- paragraphe -->
            <p><?php echo icon('mail', 16); ?> contact@terraq.tn</p> <!-- paragraphe -->
        </div>
    </div>
    <p class="footer-copy">© <?php echo date('Y'); ?> TERRAQ · Module Produits &amp; Catégories · Projet Technologies Web – Esprit School of Engineering</p> <!-- paragraphe -->
</footer> <!-- fin de footer -->
<!-- Footer End -->

<!-- Back to Top (retour en haut, affiché par main.js après 400 px de défilement) -->
<a href="#" class="back-to-top" id="backToTop" aria-label="Revenir en haut"><?php echo icon('up', 22); ?></a> <!-- lien -->

<!-- Message flash (toast) affiché une seule fois -->
<?php $f = flash(); if ($f): ?>
    <div class="toast toast-<?php echo e($f['type']); ?> show" role="status" data-auto-hide> <!-- bloc « toast » -->
        <?php echo icon($f['type'] === 'error' ? 'x' : 'check', 18); ?> <span><?php echo e($f['message']); ?></span> <!-- valeur affichée par PHP -->
    </div>
<?php endif; ?> <!-- fin de la condition -->
