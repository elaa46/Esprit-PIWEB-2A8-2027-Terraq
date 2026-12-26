<?php
require_once __DIR__ . '/../../../config/catalogue.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';  // on charge le contrôleur CategorieController
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';  // on charge le contrôleur ProduitController

$categorieC = new CategorieController();  // nouvel objet CategorieController
$produitC = new ProduitController();  // nouvel objet ProduitController

// Catégorie demandée dans l'URL : categorie.php?id=2
$categorie = $categorieC->getCategorie((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)
if (!$categorie) {  // rien trouvé ?
    rediriger('404.php');  // redirection vers une autre page
}

$tri = $_GET['tri'] ?? 'recent';  // valeur lue dans l'adresse (?...=)
$produits = $produitC->listerProduits(['categorie' => $categorie['idCategorie'], 'tri' => $tri]);  // on demande au contrôleur : listerProduits()

// petits chiffres pour le bandeau
$nbBio = count(array_filter($produits, fn($p) => $p['bio']));
$nbSaison = count(array_filter($produits, fn($p) => ProduitController::estDeSaison($p['moisDebut'], $p['moisFin'], (int) date('n'))));
$prixMin = $produits ? min(array_column($produits, 'prix')) : 0;

$pageTitle = $categorie['nom'];  // titre de l'onglet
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

    <section class="cat-banner fade-in" style="--cat: <?php echo e($categorie['couleur']); ?>"> <!-- section « cat-banner » -->
        <div>
            <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="categories.php">Catégories</a> / <span><?php echo e($categorie['nom']); ?></span></nav> <!-- navigation -->
            <h1><?php echo e($categorie['nom']); ?></h1> <!-- titre principal -->
            <p><?php echo e($categorie['description']); ?></p> <!-- paragraphe -->
            <div class="cat-stats"> <!-- bloc « cat-stats » -->
                <div><strong><?php echo count($produits); ?></strong><span>produits</span></div>
                <div><strong><?php echo $nbSaison; ?></strong><span>de saison</span></div>
                <div><strong><?php echo $nbBio; ?></strong><span>bio</span></div>
                <?php if ($produits): ?><div><strong><?php echo prix($prixMin); ?></strong><span>à partir de</span></div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            </div>
        </div>
        <img src="<?php echo IMG_URL . e($categorie['image']); ?>" alt="<?php echo e($categorie['nom']); ?>"> <!-- image (alt = texte pour l'accessibilité) -->
    </section> <!-- fin de section -->

    <form class="filters" method="get" action="categorie.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
        <input type="hidden" name="id" value="<?php echo $categorie['idCategorie']; ?>"> <!-- champ caché -->
        <p class="result-count" style="margin:0; flex:1"><?php echo count($produits); ?> produit(s) dans cette catégorie</p> <!-- paragraphe -->
        <label for="tri" class="sr-only">Trier par</label> <!-- étiquette du champ -->
        <select name="tri" id="tri" data-autosubmit-change> <!-- liste déroulante -->
            <option value="recent" <?php echo $tri === 'recent' ? 'selected' : ''; ?>>Plus récents</option> <!-- choix de la liste -->
            <option value="prix-asc" <?php echo $tri === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option> <!-- choix de la liste -->
            <option value="prix-desc" <?php echo $tri === 'prix-desc' ? 'selected' : ''; ?>>Prix décroissant</option> <!-- choix de la liste -->
            <option value="nom" <?php echo $tri === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option> <!-- choix de la liste -->
        </select>
        <noscript><button type="submit" class="btn btn-primary">Trier</button></noscript>
    </form> <!-- fin de form -->

    <?php if ($produits): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="grid-produits"> <!-- bloc « grid-produits » -->
            <?php foreach ($produits as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- boucle : un passage par élément de $produits -->
        </div>
    <?php else: ?> <!-- sinon -->
        <div class="empty"> <!-- bloc « empty » -->
            <span class="ic"><?php echo icon('basket', 34); ?></span> <!-- élément « ic » -->
            <h3>Pas encore de produits ici</h3> <!-- sous-titre -->
            <p>Cette catégorie est vide pour le moment.</p> <!-- paragraphe -->
            <a href="produits.php" class="btn btn-primary">Voir tout le catalogue</a> <!-- lien en forme de bouton -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
