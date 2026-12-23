<!-- ========== includes/footer.php : pied de page (Étape 6 de l'atelier) ========== -->
<footer class="footer"> <!-- pied -->
    <div class="footer-inner"> <!-- bloc « footer-inner » -->
        <!-- présentation -->
        <div class="footer-brand"> <!-- bloc « footer-brand » -->
            <a href="<?php echo FO_URL; ?>home.php" class="logo logo-light terraq-marque terraq-marque--clair"> <!-- lien -->
                <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
                <span>TERRAQ · Boutique</span>
            </a>
            <p>Les produits de nos fermes tunisiennes, vendus directement par ceux qui les cultivent.</p> <!-- paragraphe -->
        </div>

        <!-- achat -->
        <div>
            <h4>Acheter</h4>
            <a href="<?php echo FO_URL; ?>boutique.php">Toutes les offres</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>panier.php">Mon panier</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>ecommerce.php">Suivre ma commande</a> <!-- lien -->
        </div>

        <!-- ventes -->
        <div>
            <h4>Ventes</h4>
            <a href="<?php echo FO_URL; ?>meilleures-ventes.php">Meilleures ventes</a> <!-- lien -->
            <a href="<?php echo BO_URL; ?>?page=signin">Administration</a> <!-- lien -->
        </div>

        <!-- règle de livraison (constantes de config.php) -->
        <div>
            <h4>Livraison</h4>
            <p><?php echo icon('truck', 16); ?> Gratuite dès <?php echo SEUIL_LIVRAISON_GRATUITE; ?> DT</p> <!-- paragraphe -->
            <p><?php echo icon('clock', 16); ?> 24 à 72h partout en Tunisie</p> <!-- paragraphe -->
        </div>
    </div>
    <p class="footer-copy">© <?php echo date('Y'); ?> TERRAQ · Boutique · Module Vente &amp; E-Commerce · Projet Technologies Web – Esprit School of Engineering</p> <!-- paragraphe -->
</footer> <!-- fin de footer -->
