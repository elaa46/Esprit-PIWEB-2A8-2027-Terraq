<?php
// Carte produit réutilisable. Attend : $p (tableau produit) et $i (index pour l'animation)
$enStock = $p['stock'] > 0;
?>
<article id="produit-<?php echo $p['idProduit']; ?>" class="product-card reveal delai-<?php echo $i % 4; ?>"> <!-- carte -->
    <a href="produit.php?id=<?php echo $p['idProduit']; ?>" class="product-img"> <!-- lien -->
        <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="<?php echo e($p['nom']); ?>" loading="lazy" width="400" height="340"> <!-- image (alt = texte pour l'accessibilité) -->
        <?php if ($p['bio']): ?><span class="tag-bio"><?php echo icon('leaf', 12); ?> BIO</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php if (!$enStock): ?><span class="stock-out">Épuisé</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php if ($enStock && $p['stock'] <= ProduitBoutiqueController::STOCK_FAIBLE): ?><span class="stock-low">Plus que <?php echo (int) $p['stock']; ?> <?php echo e($p['unite']); ?></span><?php endif; ?> <!-- stock faible : on prévient le client -->
    </a>
    <?php include 'bouton-favori.php'; ?>
    <div class="product-body"> <!-- bloc « product-body » -->
        <span class="product-farm"><?php echo icon('pin', 14); ?> <?php echo e($p['ferme'] ?? ''); ?></span> <!-- élément « product-farm » -->
        <h3><a href="produit.php?id=<?php echo $p['idProduit']; ?>"><?php echo e($p['nom']); ?></a></h3> <!-- sous-titre -->
        <div class="product-foot"> <!-- bloc « product-foot » -->
            <span class="price"><?php echo prix($p['prix']); ?> <small>/ <?php echo e($p['unite']); ?></small></span> <!-- élément « price » -->
            <form action="panier.php" method="post" class="ajax-cart"> <!-- formulaire envoyé en POST -->
                <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                <input type="hidden" name="action" value="ajouter"> <!-- champ caché -->
                <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>"> <!-- champ caché -->
                <button type="submit" class="add-btn" aria-label="Ajouter <?php echo e($p['nom']); ?> au panier" <?php echo $enStock ? '' : 'disabled'; ?>> <!-- bouton d'envoi -->
                    <?php echo icon('plus', 22); ?> <!-- valeur affichée par PHP -->
                </button>
            </form> <!-- fin de form -->
        </div>
    </div>
</article> <!-- fin de article -->
