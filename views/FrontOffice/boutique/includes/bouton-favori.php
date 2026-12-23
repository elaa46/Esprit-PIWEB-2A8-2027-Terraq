<?php
// Bouton cœur « favori ». Attend : $p (tableau produit).
// Il envoie un formulaire POST à favoris.php, qui ajoute ou retire le produit.
$estFavori = ProduitBoutiqueController::estFavori($p['idProduit']);
?>
<form action="favoris.php" method="post" class="fav-form">
    <?php echo AuthBoutiqueController::champCsrf(); ?>
    <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>">
    <?php if ($estFavori): ?>
        <button type="submit" class="fav-btn actif" aria-label="Retirer <?php echo e($p['nom']); ?> des favoris" title="Retirer des favoris"><?php echo icon('heart', 20); ?></button>
    <?php else: ?>
        <button type="submit" class="fav-btn" aria-label="Ajouter <?php echo e($p['nom']); ?> aux favoris" title="Ajouter aux favoris"><?php echo icon('heart', 20); ?></button>
    <?php endif; ?>
</form>
