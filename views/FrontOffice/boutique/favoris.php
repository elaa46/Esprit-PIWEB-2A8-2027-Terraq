<?php
// =========================================================
// favoris.php : les produits préférés du visiteur
// Les favoris sont gardés dans la session : pas besoin de compte ni de table en plus
// =========================================================
require_once __DIR__ . '/../../../config/boutique.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ProduitBoutiqueController.php';
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';

$produitC = new ProduitBoutiqueController();

// Clic sur un cœur : on ajoute ou on retire le produit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!AuthBoutiqueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flash('Session expirée, réessayez.', 'error');
        rediriger('favoris.php');
    }
    $id = (int) ($_POST['idProduit'] ?? 0);
    flash($produitC->basculerFavori($id));

    // on revient à la page où se trouvait le cœur, au niveau du même produit
    $retour = $_SERVER['HTTP_REFERER'] ?? 'favoris.php';
    rediriger($retour . '#produit-' . $id);
}

$favoris = $produitC->listerFavoris();
$pageTitle = "Mes favoris";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once "includes/head.php"; ?>
</head>
<body>
<?php require_once "includes/navbar.php"; ?>

<main id="contenu" class="container">
    <div class="page-head fade-in">
        <span class="eyebrow"><?php echo icon('heart', 16); ?> Favoris</span>
        <h1>Mes favoris</h1>
        <p>Cliquez sur le cœur d'un produit pour l'ajouter ici ou l'enlever.</p>
    </div>

    <?php if ($favoris): ?>
        <div class="grid-produits">
            <?php foreach ($favoris as $i => $p) { include "includes/carte-produit.php"; } ?>
        </div>
    <?php else: ?>
        <div class="empty fade-in">
            <span class="ic"><?php echo icon('heart', 34); ?></span>
            <h3>Aucun favori pour l'instant</h3>
            <p>Parcourez les offres et cliquez sur le cœur des produits qui vous plaisent.</p>
            <a href="boutique.php" class="btn btn-primary"><?php echo icon('store', 18); ?> Voir les offres</a>
        </div>
    <?php endif; ?>
</main>

<?php require_once "includes/footer.php"; ?>
<?php require_once "includes/scripts.php"; ?>
</body>
</html>
