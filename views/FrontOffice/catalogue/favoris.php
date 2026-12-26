<?php
// =========================================================
// favoris.php : la page « Mes favoris » (fonctionnalité avancée)
// - en GET  : affiche les produits favoris
// - en POST : ajoute ou retire un produit (bouton ☆ sur la fiche produit)
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // session + fonctions utiles
require_once __DIR__ . '/includes/icons.php';                         // icônes
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';     // le pied de page liste les catégories
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';       // pour estDeSaison() dans la carte produit
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';          // jeton CSRF
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/FavorisController.php';       // la fonctionnalité

$favorisC = new FavorisController();                                  // nouvel objet FavorisController

if ($_SERVER['REQUEST_METHOD'] === 'POST') {                          // clic sur « Ajouter / Retirer des favoris »
    if (AuthCatalogueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) { // le formulaire vient bien de notre site ?
        flash($favorisC->basculer($_POST['idProduit'] ?? 0));         // on bascule et on garde le message pour la page suivante
    }
    $retour = $_POST['retour'] ?? 'favoris.php';                      // page d'où vient le clic
    rediriger(preg_match('/^[a-z\-]+\.php(\?[\w=&]*)?$/', $retour) ? $retour : 'favoris.php'); // seulement une page de notre site
}

$produits = $favorisC->produits();                                    // les produits favoris (avec leur catégorie)
$pageTitle = "Mes favoris";                                           // titre de l'onglet
$currentPage = 'favoris';                                             // lien actif du menu
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <div class="page-head fade-in"> <!-- titre de la page -->
        <span class="eyebrow"><?php echo icon('star', 16); ?> Ma sélection</span>
        <h1>Mes favoris</h1>
        <p>Les produits que vous avez gardés (<?php echo count($produits); ?> / <?php echo FavorisController::MAX_FAVORIS; ?> maximum).</p>
    </div>

    <?php if ($produits): ?> <!-- au moins un favori -->
        <div class="grid-produits">
            <?php foreach ($produits as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- même carte que le catalogue -->
        </div>
    <?php else: ?> <!-- aucun favori -->
        <div class="empty fade-in">
            <span class="ic"><?php echo icon('star', 34); ?></span>
            <h3>Pas encore de favoris</h3>
            <p>Ouvrez un produit et cliquez sur « Ajouter aux favoris ».</p>
            <a href="produits.php" class="btn btn-primary">Voir le catalogue</a>
        </div>
    <?php endif; ?>

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
