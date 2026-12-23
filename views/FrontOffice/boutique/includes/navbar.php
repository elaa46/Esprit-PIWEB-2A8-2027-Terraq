<?php
// =========================================================
// includes/navbar.php : barre de navigation (Étape 5 de l'atelier)
// Partie dynamique : lien actif + pastille du panier + liens selon la session
// =========================================================
require_once __DIR__ . '/../../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';       // pour savoir qui est connecté

$nbPanier = isset($_SESSION['panier']) ? array_sum($_SESSION['panier']) : 0; // nombre d'articles dans le panier
$pageActive = basename($_SERVER['PHP_SELF'], '.php');                 // nom du fichier affiché (ex : "boutique")

$liens = [                                                            // page => [texte, icône]
    'home'              => ['Accueil', 'home'],
    'boutique'          => ['Boutique', 'store'],
    'meilleures-ventes' => ['Top ventes', 'trophy'],
    'ecommerce'         => ['Mes commandes', 'package'],
    'favoris'           => ['Favoris', 'heart'],
];
?>
<a class="skip-link" href="#contenu">Aller au contenu</a> <!-- accessibilité clavier -->
<?php require_once __DIR__ . '/../../../../config/terraq.php'; terraqBarre('boutique'); ?> <!-- intégration : barre commune vers tous les modules -->

<!-- Navbar Start -->
<header class="navbar" id="navbar"> <!-- en-tête -->
    <div class="nav-inner"> <!-- bloc « nav-inner » -->
        <a href="<?php echo FO_URL; ?>home.php" class="logo terraq-marque" aria-label="Boutique TERRAQ - accueil"> <!-- lien -->
            <span class="terraq-marque__t" aria-hidden="true">T</span> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
            <span>Boutique</span>
        </a>

        <nav class="nav-links" id="navLinks" aria-label="Navigation principale"> <!-- navigation -->
            <!-- liens principaux : "active" sur la page courante -->
            <?php foreach ($liens as $page => $lien): ?> <!-- boucle : un passage par élément de $liens -->
                <a href="<?php echo FO_URL . $page; ?>.php" class="<?php echo $pageActive === $page ? 'active' : ''; ?>"> <!-- lien -->
                    <?php echo icon($lien[1], 18); ?> <?php echo $lien[0]; ?> <!-- valeur affichée par PHP -->
                </a>
            <?php endforeach; ?> <!-- fin de la boucle -->

            <!-- liens qui dépendent de la session (rôle lu côté serveur) -->
            <?php if (AuthBoutiqueController::hasRole('admin')): ?> <!-- affiché seulement si la condition est vraie -->
                <a href="<?php echo BO_URL; ?>"><?php echo icon('dashboard', 18); ?> Administration</a> <!-- lien -->
            <?php elseif (AuthBoutiqueController::isAuthenticated()): ?> <!-- sinon, si... -->
                <a href="<?php echo FO_URL; ?>mon-espace.php" class="<?php echo $pageActive === 'mon-espace' ? 'active' : ''; ?>"><?php echo icon('user', 18); ?> Mon espace</a> <!-- le nom et la déconnexion sont déjà dans la barre TERRAQ au-dessus -->
            <?php else: ?> <!-- sinon -->
                <a href="<?php echo FO_URL; ?>connexion.php" class="<?php echo $pageActive === 'connexion' ? 'active' : ''; ?>"><?php echo icon('user', 18); ?> Connexion</a> <!-- lien -->
            <?php endif; ?> <!-- fin de la condition -->
        </nav> <!-- fin de nav -->

        <div class="nav-actions"> <!-- bloc « nav-actions » -->
            <!-- panier + pastille (mise à jour en direct par main.js) -->
            <a href="<?php echo FO_URL; ?>panier.php" class="cart-btn <?php echo $pageActive === 'panier' ? 'active' : ''; ?>" id="cartBtn" aria-label="Panier, <?php echo (int) $nbPanier; ?> article(s)"> <!-- lien -->
                <?php echo icon('cart', 22); ?> <!-- valeur affichée par PHP -->
                <span class="cart-count <?php echo $nbPanier ? '' : 'hidden'; ?>" id="cartCount"><?php echo (int) $nbPanier; ?></span> <!-- élément « cart-count » -->
            </a>
            <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="navLinks"> <!-- bouton -->
                <?php echo icon('menu', 24); ?> <!-- valeur affichée par PHP -->
            </button>
        </div>
    </div>
</header> <!-- fin de header -->
<!-- Navbar End -->

<!-- message flash (toast) affiché une seule fois -->
<?php $f = flash(); if ($f): ?>
    <div class="toast toast-<?php echo e($f['type']); ?> show" role="status" data-auto-hide> <!-- bloc « toast » -->
        <?php echo icon($f['type'] === 'error' ? 'x' : 'check', 18); ?> <!-- valeur affichée par PHP -->
        <span><?php echo e($f['message']); ?></span>
    </div>
<?php endif; ?> <!-- fin de la condition -->
