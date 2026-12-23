<?php
// =========================================================
// mon-espace.php : espace personnel (FrontOffice, rôle "user")
// On y retrouve les commandes passées avec l'e-mail du compte
// =========================================================
require_once __DIR__ . '/../../../config/boutique.php';                           // session sécurisée
require_once __DIR__ . '/includes/icons.php';                         // icônes + badgeStatut()
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // comptes
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ECommerceController.php';     // commandes

AuthBoutiqueController::requireAuth('connexion.php');                         // page protégée

$auth = new AuthBoutiqueController();  // nouvel objet AuthBoutiqueController
$user = $auth->findById((int) $_SESSION['user_id']);                  // on relit le compte en base
if (!$user) {                                                         // compte supprimé pendant la session
    $auth->logout();
    rediriger('connexion.php');  // redirection vers une autre page
}

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController
$commandes = $ecommerceC->commandesParEmail($user->getEmail());       // commandes liées à l'e-mail du compte
$_SESSION['emailClient'] = $user->getEmail();                         // "Mes commandes" et la commande utilisent cet e-mail

$pageTitle = "Mon espace";                                            // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu"> <!-- contenu principal de la page -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <!-- carte du compte (tout passe par e() contre le XSS) -->
            <div class="auth-card wide fade-in"> <!-- bloc « auth-card » -->
                <span class="eyebrow"><?php echo icon('user', 16); ?> Espace personnel</span> <!-- élément « eyebrow » -->
                <h1>Bonjour, <?php echo e($user->getUsername()); ?></h1> <!-- titre principal -->
                <span class="badge badge-info">Rôle : <?php echo e($user->getRole()); ?></span> <!-- élément « badge » -->
                <ul class="meta-list"> <!-- liste -->
                    <li><strong>E-mail :</strong> <?php echo e($user->getEmail()); ?></li> <!-- élément de liste -->
                    <li><strong>Membre depuis :</strong> <?php echo e(date('d/m/Y', strtotime($user->getCreatedAt()))); ?></li> <!-- élément de liste -->
                </ul>
                <a href="deconnexion.php" class="btn btn-ghost"><?php echo icon('logout', 16); ?> Se déconnecter</a> <!-- lien en forme de bouton -->
            </div>

            <!-- commandes du compte -->
            <div class="auth-card wide reveal" style="margin-top:28px"> <!-- bloc « auth-card » -->
                <h2>Mes commandes (<?php echo count($commandes); ?>)</h2> <!-- titre de section -->
                <?php if (!$commandes): ?> <!-- affiché seulement si la condition est vraie -->
                    <p class="muted">Aucune commande pour le moment. <a href="boutique.php">Découvrir la boutique</a></p> <!-- texte secondaire -->
                <?php endif; ?> <!-- fin de la condition -->
                <?php foreach ($commandes as $c): ?> <!-- boucle : un passage par élément de $commandes -->
                    <div class="mini-line"> <!-- bloc « mini-line » -->
                        <span><strong><?php echo e($c['reference']); ?></strong> · <?php echo date('d/m/Y', strtotime($c['dateCommande'])); ?> · <?php echo (int) $c['nbArticles']; ?> article(s)</span>
                        <span><?php echo badgeStatut($c['statutCommande']); ?> <strong><?php echo prix($c['total']); ?></strong><?php if ($c['statutCommande'] === 'En attente'): ?> · <a href="modifier-commande.php?ref=<?php echo urlencode($c['reference']); ?>">Modifier</a><?php endif; ?></span> <!-- lien Modifier si encore « En attente » -->
                    </div>
                <?php endforeach; ?> <!-- fin de la boucle -->
                <?php if ($commandes): ?><a href="ecommerce.php" class="btn btn-primary" style="margin-top:16px"><?php echo icon('package', 16); ?> Suivre mes commandes</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            </div>
        </div>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
