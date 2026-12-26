<?php
require_once __DIR__ . '/../../../config/catalogue.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';  // on charge le contrôleur CategorieController
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';  // on charge le contrôleur ProduitController

$categorieC = new CategorieController();  // nouvel objet CategorieController
$categories = $categorieC->listerCategories();  // on demande au contrôleur : listerCategories()

$pageTitle = "Catégories";  // titre de l'onglet
$currentPage = 'categories';  // page courante (lien actif du menu)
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

    <div class="page-head fade-in"> <!-- bloc « page-head » -->
        <span class="eyebrow"><?php echo icon('grid', 16); ?> Catégories</span> <!-- élément « eyebrow » -->
        <h1>Nos familles de produits</h1> <!-- titre principal -->
        <p><?php echo count($categories); ?> catégories pour trouver rapidement ce que vous cherchez.</p> <!-- paragraphe -->
    </div>

    <?php if (!$categories): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="empty"> <!-- bloc « empty » -->
            <span class="ic"><?php echo icon('grid', 34); ?></span> <!-- élément « ic » -->
            <h3>Aucune catégorie pour le moment</h3> <!-- sous-titre -->
            <p>Les catégories apparaîtront ici dès qu'elles seront créées.</p> <!-- paragraphe -->
        </div>
    <?php else: ?> <!-- sinon -->
        <div class="cat-grid"> <!-- bloc « cat-grid » -->
            <?php foreach ($categories as $i => $c): ?> <!-- boucle : un passage par élément de $categories -->
                <a href="categorie.php?id=<?php echo $c['idCategorie']; ?>" class="cat-card reveal" style="--i: <?php echo $i % 3; ?>; --cat: <?php echo e($c['couleur']); ?>"> <!-- lien -->
                    <img src="<?php echo IMG_URL . e($c['image']); ?>" alt="" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
                    <span class="count"><?php echo $c['nbProduits']; ?> produit<?php echo $c['nbProduits'] > 1 ? 's' : ''; ?></span> <!-- élément « count » -->
                    <h3><?php echo e($c['nom']); ?></h3> <!-- sous-titre -->
                    <p><?php echo e($c['description']); ?></p> <!-- paragraphe -->
                    <span class="go">Voir les produits <?php echo icon('arrow', 16); ?></span> <!-- élément « go » -->
                </a>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
