<?php
// $currentPage est fourni par le ControllerUtilisateurs (voir controllers/ControllerUtilisateurs.php)
$currentPage = $currentPage ?? 'dashboard';  // page courante (lien actif du menu)
// Chaque lien n'apparaît que si le rôle a la permission correspondante
?>
    <!-- ======== sidebar-nav start =========== -->
    <aside class="sidebar" id="sidebar"> <!-- colonne latérale -->
        <a href="<?php echo url('dashboard'); ?>" class="logo terraq-marque terraq-marque--clair"> <!-- lien -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Utilisateurs <em>Admin</em></span>
        </a>
        <?php require_once __DIR__ . '/../../../../config/terraq.php'; terraqLienPortail(); ?> <!-- intégration : retour au portail -->

        <nav aria-label="Menu administration"> <!-- navigation -->
            <p class="nav-title">Général</p> <!-- paragraphe -->
            <ul> <!-- liste -->
                <li><a href="<?php echo url('dashboard'); ?>" class="<?php echo isActive('dashboard', $currentPage); ?>"><?php echo icon('dashboard', 20); ?> Tableau de bord</a></li> <!-- élément de liste -->
            </ul>

            <p class="nav-title">Utilisateurs</p> <!-- paragraphe -->
            <ul> <!-- liste -->
                <?php if (AuthController::peut('utilisateurs.voir')): ?> <!-- affiché seulement si la condition est vraie -->
                    <li><a href="<?php echo url('utilisateurs'); ?>" class="<?php echo isActive('utilisateurs', $currentPage); ?>"><?php echo icon('users', 20); ?> Utilisateurs</a></li> <!-- élément de liste -->
                <?php endif; ?> <!-- fin de la condition -->
                <?php if (AuthController::peut('roles.gerer')): ?> <!-- affiché seulement si la condition est vraie -->
                    <li><a href="<?php echo url('roles'); ?>" class="<?php echo isActive('roles', $currentPage); ?>"><?php echo icon('key', 20); ?> Rôles &amp; permissions</a></li> <!-- élément de liste -->
                <?php endif; ?> <!-- fin de la condition -->
                <?php if (AuthController::peut('journal.voir')): ?> <!-- affiché seulement si la condition est vraie -->
                    <li><a href="<?php echo url('journal'); ?>" class="<?php echo isActive('journal', $currentPage); ?>"><?php echo icon('clock', 20); ?> Journal des connexions</a></li> <!-- élément de liste -->
                <?php endif; ?> <!-- fin de la condition -->
            </ul>

            <?php if (AuthController::peut('utilisateurs.gerer')): ?> <!-- affiché seulement si la condition est vraie -->
                <p class="nav-title">Ajout rapide</p> <!-- paragraphe -->
                <ul> <!-- liste -->
                    <li><a href="<?php echo url('utilisateur-ajouter'); ?>"><?php echo icon('plus', 20); ?> Nouvel utilisateur</a></li> <!-- élément de liste -->
                </ul>
            <?php endif; ?> <!-- fin de la condition -->
        </nav> <!-- fin de nav -->

        <div class="sidebar-bottom"> <!-- bloc « sidebar-bottom » -->
            <a href="<?php echo FO_URL; ?>index.php" target="_blank"><?php echo icon('store', 20); ?> Voir le site</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>profil.php"><?php echo icon('user', 20); ?> Mon profil</a> <!-- lien -->
            <form method="post" action="<?php echo url('logout'); ?>"> <!-- formulaire envoyé en POST -->
                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                <button type="submit"><?php echo icon('logout', 20); ?> Déconnexion</button> <!-- bouton d'envoi -->
            </form> <!-- fin de form -->
        </div>
    </aside> <!-- fin de aside -->
