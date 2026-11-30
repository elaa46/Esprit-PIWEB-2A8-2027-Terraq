<?php
// Carte produit réutilisable. Attend : $p (un produit avec nomCategorie et couleur) et $i (index pour l'animation)
$deSaison = Produit::estDeSaison($p['moisDebut'], $p['moisFin'], (int) date('n'));
?>
<article class="product-card reveal" style="--i: <?php echo ($i ?? 0) % 4; ?>; --cat: <?php echo e($p['couleur']); ?>">
    <a href="produit.php?id=<?php echo $p['idProduit']; ?>" class="product-img">
        <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="<?php echo e($p['nom']); ?>" loading="lazy" width="400" height="340">
        <span class="badges">
            <?php if ($p['bio']): ?><span class="tag-bio"><?php echo icon('leaf', 12); ?> BIO</span><?php endif; ?>
            <?php if ($deSaison): ?><span class="tag-saison"><?php echo icon('sun', 12); ?> De saison</span><?php endif; ?>
        </span>
        <?php if ($p['stock'] == 0): ?><span class="stock-out">Rupture de stock</span><?php endif; ?>
    </a>
    <div class="product-body">
        <a href="categorie.php?id=<?php echo $p['idCategorie']; ?>" class="cat-label"><?php echo e($p['nomCategorie']); ?></a>
        <h3><a href="produit.php?id=<?php echo $p['idProduit']; ?>"><?php echo e($p['nom']); ?></a></h3>
        <span class="origine"><?php echo icon('pin', 14); ?> <?php echo e($p['origine']); ?></span>
        <div class="product-foot">
            <span class="price"><?php echo prix($p['prix']); ?> <small>/ <?php echo e($p['unite']); ?></small></span>
            <a href="produit.php?id=<?php echo $p['idProduit']; ?>" class="add-btn" aria-label="Voir <?php echo e($p['nom']); ?>"><?php echo icon('arrow', 20); ?></a>
        </div>
    </div>
</article>
