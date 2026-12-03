<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../controllers/CategorieController.php';
require_once __DIR__ . '/../controllers/ProduitController.php';

$categorieC = new CategorieController();
$produitC = new ProduitController();

// Catégorie demandée dans l'URL : categorie.php?id=2
$categorie = $categorieC->getCategorie((int) ($_GET['id'] ?? 0));
if (!$categorie) {
    rediriger('404.php');
}

$tri = $_GET['tri'] ?? 'recent';
$produits = $produitC->listerProduits(['categorie' => $categorie['idCategorie'], 'tri' => $tri]);

// petits chiffres pour le bandeau
$nbBio = count(array_filter($produits, fn($p) => $p['bio']));
$nbSaison = count(array_filter($produits, fn($p) => Produit::estDeSaison($p['moisDebut'], $p['moisFin'], (int) date('n'))));
$prixMin = $produits ? min(array_column($produits, 'prix')) : 0;

$pageTitle = $categorie['nom'];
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

    <section class="cat-banner fade-in" style="--cat: <?php echo e($categorie['couleur']); ?>">
        <div>
            <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="categories.php">Catégories</a> / <span><?php echo e($categorie['nom']); ?></span></nav>
            <h1><?php echo e($categorie['nom']); ?></h1>
            <p><?php echo e($categorie['description']); ?></p>
            <div class="cat-stats">
                <div><strong><?php echo count($produits); ?></strong><span>produits</span></div>
                <div><strong><?php echo $nbSaison; ?></strong><span>de saison</span></div>
                <div><strong><?php echo $nbBio; ?></strong><span>bio</span></div>
                <?php if ($produits): ?><div><strong><?php echo prix($prixMin); ?></strong><span>à partir de</span></div><?php endif; ?>
            </div>
        </div>
        <img src="<?php echo IMG_URL . e($categorie['image']); ?>" alt="<?php echo e($categorie['nom']); ?>">
    </section>

    <form class="filters" method="get" action="categorie.php">
        <input type="hidden" name="id" value="<?php echo $categorie['idCategorie']; ?>">
        <p class="result-count" style="margin:0; flex:1"><?php echo count($produits); ?> produit(s) dans cette catégorie</p>
        <label for="tri" class="sr-only">Trier par</label>
        <select name="tri" id="tri" data-autosubmit-change>
            <option value="recent" <?php echo $tri === 'recent' ? 'selected' : ''; ?>>Plus récents</option>
            <option value="prix-asc" <?php echo $tri === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option>
            <option value="prix-desc" <?php echo $tri === 'prix-desc' ? 'selected' : ''; ?>>Prix décroissant</option>
            <option value="nom" <?php echo $tri === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option>
        </select>
        <noscript><button type="submit" class="btn btn-primary">Trier</button></noscript>
    </form>

    <?php if ($produits): ?>
        <div class="grid-produits">
            <?php foreach ($produits as $i => $p) { include 'includes/carte-produit.php'; } ?>
        </div>
    <?php else: ?>
        <div class="empty">
            <span class="ic"><?php echo icon('basket', 34); ?></span>
            <h3>Pas encore de produits ici</h3>
            <p>Cette catégorie est vide pour le moment.</p>
            <a href="produits.php" class="btn btn-primary">Voir tout le catalogue</a>
        </div>
    <?php endif; ?>

</main>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/scripts.php'; ?>

</body>

</html>
