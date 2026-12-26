<?php
// Carte produit réutilisable. Attend : $p (un produit avec nomCategorie et couleur) et $i (index pour l'animation)
$deSaison = ProduitController::estDeSaison($p['moisDebut'], $p['moisFin'], (int) date('n'));
?>
<article class="product-card reveal" style="--i: <?php echo ($i ?? 0) % 4; ?>; --cat: <?php echo e($p['couleur']); ?>"> <!-- carte -->
    <a href="produit.php?id=<?php echo $p['idProduit']; ?>" class="product-img"> <!-- lien -->
        <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="<?php echo e($p['nom']); ?>" loading="lazy" width="400" height="340"> <!-- image (alt = texte pour l'accessibilité) -->
        <span class="badges"> <!-- élément « badges » -->
            <?php if ($p['bio']): ?><span class="tag-bio"><?php echo icon('leaf', 12); ?> BIO</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            <?php if ($deSaison): ?><span class="tag-saison"><?php echo icon('sun', 12); ?> De saison</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </span>
        <?php if ($p['stock'] == 0): ?><span class="stock-out">Rupture de stock</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    </a>
    <div class="product-body"> <!-- bloc « product-body » -->
        <a href="categorie.php?id=<?php echo $p['idCategorie']; ?>" class="cat-label"><?php echo e($p['nomCategorie']); ?></a> <!-- lien -->
        <h3><a href="produit.php?id=<?php echo $p['idProduit']; ?>"><?php echo e($p['nom']); ?></a></h3> <!-- sous-titre -->
        <span class="origine"><?php echo icon('pin', 14); ?> <?php echo e($p['origine']); ?></span> <!-- élément « origine » -->
        <div class="product-foot"> <!-- bloc « product-foot » -->
            <span class="price"><?php echo prix($p['prix']); ?> <small>/ <?php echo e($p['unite']); ?></small></span> <!-- élément « price » -->
            <span class="card-actions"> <!-- deux petits boutons ronds -->
                <a href="<?php echo e(lienBoutique($p['nom'])); ?>" class="add-btn add-btn-shop" aria-label="Acheter <?php echo e($p['nom']); ?> dans la boutique" title="Acheter dans la boutique"><?php echo icon('basket', 18); ?></a> <!-- liaison vers la boutique (module Vente) -->
                <a href="produit.php?id=<?php echo $p['idProduit']; ?>" class="add-btn" aria-label="Voir <?php echo e($p['nom']); ?>"><?php echo icon('arrow', 20); ?></a> <!-- lien -->
            </span>
        </div>
    </div>
</article> <!-- fin de article -->
