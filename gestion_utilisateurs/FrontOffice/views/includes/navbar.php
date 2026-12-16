<?php
// $currentPage doit être défini dans la page appelante (ex : $currentPage = 'profil';)
if (!isset($currentPage)) {
    $currentPage = '';  // page courante (lien actif du menu)
}

// Retourne "active" si le lien correspond à la page courante
function navActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';
}
?>
<a class="skip-link" href="#contenu">Aller au contenu</a> <!-- lien -->
<?php require_once __DIR__ . '/../../../../assets/terraq.php'; terraqBarre('gestion_utilisateurs'); ?> <!-- intégration : barre commune vers tous les modules -->

<!-- Navbar Start -->
<header class="navbar" id="navbar"> <!-- en-tête -->
    <div class="nav-inner"> <!-- bloc « nav-inner » -->
        <a href="index.php" class="logo terraq-marque" aria-label="Utilisateurs TERRAQ - accueil"> <!-- lien -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Utilisateurs</span>
        </a>

        <nav class="nav-links" id="navLinks" aria-label="Navigation principale"> <!-- navigation -->
            <a href="index.php" class="<?php echo navActive('index', $currentPage); ?>"><?php echo icon('home', 18); ?> Accueil</a> <!-- lien -->
            <?php if ($moi): ?> <!-- affiché seulement si la condition est vraie -->
                <a href="profil.php" class="<?php echo navActive('profil', $currentPage); ?>"><?php echo icon('user', 18); ?> Mon espace</a> <!-- lien -->
                <?php if (AuthController::peut('dashboard.voir')): ?> <!-- affiché seulement si la condition est vraie -->
                    <a href="<?php echo BO_URL; ?>"><?php echo icon('dashboard', 18); ?> Administration</a> <!-- lien -->
                <?php endif; ?> <!-- fin de la condition -->
            <?php else: ?> <!-- sinon -->
                <a href="connexion.php" class="<?php echo navActive('connexion', $currentPage); ?>"><?php echo icon('login', 18); ?> Connexion</a> <!-- lien -->
                <a href="inscription.php" class="nav-cta <?php echo navActive('inscription', $currentPage); ?>"><?php echo icon('sprout', 18); ?> Créer un compte</a> <!-- lien -->
            <?php endif; ?> <!-- fin de la condition -->
        </nav> <!-- fin de nav -->

        <div class="nav-actions"> <!-- bloc « nav-actions » -->
            <?php if ($moi): ?> <!-- affiché seulement si la condition est vraie -->
                <a href="profil.php" class="nav-user" title="Mon espace"> <!-- lien -->
                    <?php echo avatar($moi, 'avatar-sm'); ?> <!-- valeur affichée par PHP -->
                    <span><?php echo e($moi['prenom']); ?><small><?php echo e($moi['nomRole']); ?></small></span>
                </a>
                <form method="post" action="deconnexion.php"> <!-- formulaire envoyé en POST -->
                    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                    <button type="submit" class="icon-btn" aria-label="Se déconnecter" title="Se déconnecter"><?php echo icon('logout', 20); ?></button> <!-- bouton d'envoi -->
                </form> <!-- fin de form -->
            <?php endif; ?> <!-- fin de la condition -->
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="navLinks"> <!-- bouton -->
                <?php echo icon('menu', 24); ?> <!-- valeur affichée par PHP -->
            </button>
        </div>
    </div>
</header> <!-- fin de header -->
<!-- Navbar End -->
