<?php
// =========================================================
// mon-espace.php : espace personnel (FrontOffice, rôle "user")
// Page protégée : requireAuth() est appelé tout en haut
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // session sécurisée
require_once __DIR__ . '/includes/icons.php';                         // icônes
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';          // sessions et comptes
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';     // footer
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';       // produits de saison

AuthCatalogueController::requireAuth('connexion.php');                         // pas connecté -> page de connexion

$auth = new AuthCatalogueController();                                         // contrôleur
$user = $auth->findById((int) $_SESSION['user_id']);                  // on relit le compte en base
if (!$user) {                                                         // compte supprimé pendant que la session était ouverte
    $auth->logout();                                                  // on ferme la session
    rediriger('connexion.php');                                       // et on renvoie vers la connexion
}

$produitC = new ProduitController();                                  // pour proposer des produits
$deSaison = array_slice($produitC->listerProduits(['saison' => 1]), 0, 4); // 4 produits de saison

$pageTitle = "Mon espace";                                            // titre de l'onglet
$currentPage = 'mon-espace';                                          // lien actif
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu"> <!-- contenu principal de la page -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <!-- carte du compte : toutes les valeurs passent par e() (anti XSS) -->
            <div class="auth-card wide fade-in"> <!-- bloc « auth-card » -->
                <span class="eyebrow"><?php echo icon('leaf', 16); ?> Espace personnel</span> <!-- élément « eyebrow » -->
                <h1>Bonjour, <?php echo e($user->getUsername()); ?></h1> <!-- titre principal -->
                <span class="badge badge-info">Rôle : <?php echo e($user->getRole()); ?></span> <!-- élément « badge » -->
                <ul class="meta-list"> <!-- liste -->
                    <li><strong>E-mail :</strong> <?php echo e($user->getEmail()); ?></li> <!-- élément de liste -->
                    <li><strong>Membre depuis :</strong> <?php echo e(date('d/m/Y', strtotime($user->getCreatedAt()))); ?></li> <!-- élément de liste -->
                </ul>
                <p class="helper">Cet espace est le FrontOffice. Seuls les administrateurs peuvent ouvrir le BackOffice.</p> <!-- paragraphe -->
                <a href="deconnexion.php" class="btn btn-ghost"><?php echo icon('x', 16); ?> Se déconnecter</a> <!-- lien en forme de bouton -->
            </div>

            <!-- suggestions : produits de saison -->
            <?php if ($deSaison): ?> <!-- affiché seulement si la condition est vraie -->
            <div class="section-head reveal" style="margin-top:48px"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow"><?php echo icon('sun', 16); ?> Pour vous</span> <!-- élément « eyebrow » -->
                    <h2>En pleine saison ce mois-ci</h2> <!-- titre de section -->
                </div>
            </div>
            <div class="grid-produits"> <!-- bloc « grid-produits » -->
                <?php foreach ($deSaison as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- boucle : un passage par élément de $deSaison -->
            </div>
            <?php endif; ?> <!-- fin de la condition -->
        </div>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
