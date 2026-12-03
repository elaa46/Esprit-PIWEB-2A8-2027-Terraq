<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../controllers/CategorieController.php';
require_once __DIR__ . '/../controllers/ProduitController.php';

$categorieC = new CategorieController();
$categories = $categorieC->listerCategories();

$pageTitle = "Catégories";
$currentPage = 'categories';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?>
</head>

<body>

<?php require_once 'includes/spinner.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<main id="contenu" class="container">

    <div class="page-head fade-in">
        <span class="eyebrow"><?php echo icon('grid', 16); ?> Catégories</span>
        <h1>Nos familles de produits</h1>
        <p><?php echo count($categories); ?> catégories pour trouver rapidement ce que vous cherchez.</p>
    </div>

    <?php if (!$categories): ?>
        <div class="empty">
            <span class="ic"><?php echo icon('grid', 34); ?></span>
            <h3>Aucune catégorie pour le moment</h3>
            <p>Les catégories apparaîtront ici dès qu'elles seront créées.</p>
        </div>
    <?php else: ?>
        <div class="cat-grid">
            <?php foreach ($categories as $i => $c): ?>
                <a href="categorie.php?id=<?php echo $c['idCategorie']; ?>" class="cat-card reveal" style="--i: <?php echo $i % 3; ?>; --cat: <?php echo e($c['couleur']); ?>">
                    <img src="<?php echo IMG_URL . e($c['image']); ?>" alt="" loading="lazy">
                    <span class="count"><?php echo $c['nbProduits']; ?> produit<?php echo $c['nbProduits'] > 1 ? 's' : ''; ?></span>
                    <h3><?php echo e($c['nom']); ?></h3>
                    <p><?php echo e($c['description']); ?></p>
                    <span class="go">Voir les produits <?php echo icon('arrow', 16); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/scripts.php'; ?>

</body>

</html>
