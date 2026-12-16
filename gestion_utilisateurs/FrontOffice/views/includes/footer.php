<!-- Footer Start -->
<footer class="footer"> <!-- pied -->
    <div class="footer-inner"> <!-- bloc « footer-inner » -->
        <div class="footer-brand"> <!-- bloc « footer-brand » -->
            <a href="index.php" class="logo logo-light terraq-marque terraq-marque--clair"> <!-- lien -->
                <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
                <span>TERRAQ · Utilisateurs</span>
            </a>
            <p>La plateforme qui aide les agriculteurs tunisiens à vendre leur récolte et à trouver du conseil.</p> <!-- paragraphe -->
        </div>

        <div>
            <h4>Mon compte</h4>
            <?php if ($moi): ?> <!-- affiché seulement si la condition est vraie -->
                <a href="profil.php">Mon espace</a> <!-- lien -->
                <a href="profil-modifier.php">Modifier mon profil</a> <!-- lien -->
                <a href="mot-de-passe.php">Changer le mot de passe</a> <!-- lien -->
            <?php else: ?> <!-- sinon -->
                <a href="connexion.php">Connexion</a> <!-- lien -->
                <a href="inscription.php">Créer un compte</a> <!-- lien -->
                <a href="mot-de-passe-oublie.php">Mot de passe oublié</a> <!-- lien -->
            <?php endif; ?> <!-- fin de la condition -->
        </div>

        <div>
            <h4>Sécurité</h4>
            <p><?php echo icon('lock', 16); ?> Mots de passe chiffrés</p> <!-- paragraphe -->
            <p><?php echo icon('clock', 16); ?> Déconnexion après 30 min</p> <!-- paragraphe -->
            <p><?php echo icon('shield', 16); ?> Verrouillage après 5 erreurs</p> <!-- paragraphe -->
        </div>

        <div>
            <h4>Contact</h4>
            <p><?php echo icon('pin', 16); ?> Esprit, Ariana – Tunisie</p> <!-- paragraphe -->
            <p><?php echo icon('mail', 16); ?> contact@terraq.tn</p> <!-- paragraphe -->
        </div>
    </div>
    <p class="footer-copy">© <?php echo date('Y'); ?> TERRAQ · Module Gestion des utilisateurs · Projet Technologies Web – Esprit</p> <!-- paragraphe -->
</footer> <!-- fin de footer -->
<!-- Footer End -->

<!-- Back to Top -->
<a href="#" class="back-to-top" id="backToTop" aria-label="Revenir en haut"><?php echo icon('up', 22); ?></a> <!-- lien -->

<?php $f = flash(); if ($f): ?>
    <div class="toast toast-<?php echo e($f['type']); ?> show" role="status" data-auto-hide> <!-- bloc « toast » -->
        <?php echo icon($f['type'] === 'error' ? 'alert' : 'check', 18); ?> <span><?php echo e($f['message']); ?></span> <!-- valeur affichée par PHP -->
    </div>
<?php endif; ?> <!-- fin de la condition -->
