<?php
require_once __DIR__ . '/../../../config/catalogue.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';  // on charge le contrôleur CategorieController
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';  // on charge le contrôleur ProduitController

$categorieC = new CategorieController();  // nouvel objet CategorieController
$produitC = new ProduitController();  // nouvel objet ProduitController

// Filtres reçus dans l'URL
$filtres = [
    'q'         => trim($_GET['q'] ?? ''),
    'categorie' => (int) ($_GET['categorie'] ?? 0),
    'tri'       => $_GET['tri'] ?? 'recent',
    'bio'       => isset($_GET['bio']),
    'saison'    => isset($_GET['saison']),
];

$produits = $produitC->listerProduits($filtres);  // on demande au contrôleur : listerProduits()
$categories = $categorieC->listerCategories();  // on demande au contrôleur : listerCategories()

// nom de la catégorie choisie (pour l'étiquette de filtre)
$nomCategorie = '';
foreach ($categories as $c) {  // on parcourt chaque élément de $categories
    if ($c['idCategorie'] == $filtres['categorie']) $nomCategorie = $c['nom'];
}

// lien qui retire un seul filtre en gardant les autres
function lienSansFiltre($cle)
{
    $params = $_GET;
    unset($params[$cle]);
    return 'produits.php' . ($params ? '?' . http_build_query($params) : '');
}

$pageTitle = $filtres['saison'] ? "Produits de saison" : "Produits";  // titre de l'onglet
$currentPage = $filtres['saison'] ? 'saison' : 'produits';  // page courante (lien actif du menu)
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
        <?php if ($filtres['saison']): ?> <!-- affiché seulement si la condition est vraie -->
            <span class="eyebrow"><?php echo icon('sun', 16); ?> <?php echo nomMois(date('n')); ?></span> <!-- élément « eyebrow » -->
            <h1>Produits de saison</h1> <!-- titre principal -->
            <p>Les produits récoltés en <?php echo mb_strtolower(nomMois(date('n'))); ?>, selon leur calendrier de saison.</p> <!-- paragraphe -->
        <?php else: ?> <!-- sinon -->
            <span class="eyebrow"><?php echo icon('basket', 16); ?> Catalogue</span> <!-- élément « eyebrow » -->
            <h1>Tous les produits</h1> <!-- titre principal -->
            <p>Cherchez par nom ou par région, filtrez par catégorie.</p> <!-- paragraphe -->
        <?php endif; ?> <!-- fin de la condition -->
    </div>

    <form class="filters fade-in" style="--i:1" method="get" action="produits.php" role="search"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
        <?php if ($filtres['saison']): ?><input type="hidden" name="saison" value="1"><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <div class="search-box"> <!-- bloc « search-box » -->
            <?php echo icon('search', 18); ?> <!-- valeur affichée par PHP -->
            <label for="q" class="sr-only">Rechercher</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" placeholder="Nom du produit, région..." value="<?php echo e($filtres['q']); ?>"> <!-- champ de recherche -->
        </div>
        <label for="categorie" class="sr-only">Catégorie</label> <!-- étiquette du champ -->
        <select name="categorie" id="categorie" data-autosubmit-change> <!-- liste déroulante -->
            <option value="">Toutes les catégories</option> <!-- choix de la liste -->
            <?php foreach ($categories as $c): ?> <!-- boucle : un passage par élément de $categories -->
                <option value="<?php echo $c['idCategorie']; ?>" <?php echo $filtres['categorie'] == $c['idCategorie'] ? 'selected' : ''; ?>> <!-- choix de la liste -->
                    <?php echo e($c['nom']); ?> (<?php echo $c['nbProduits']; ?>)
                </option>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </select>
        <label for="tri" class="sr-only">Trier par</label> <!-- étiquette du champ -->
        <select name="tri" id="tri" data-autosubmit-change> <!-- liste déroulante -->
            <option value="recent" <?php echo $filtres['tri'] === 'recent' ? 'selected' : ''; ?>>Plus récents</option> <!-- choix de la liste -->
            <option value="prix-asc" <?php echo $filtres['tri'] === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option> <!-- choix de la liste -->
            <option value="prix-desc" <?php echo $filtres['tri'] === 'prix-desc' ? 'selected' : ''; ?>>Prix décroissant</option> <!-- choix de la liste -->
            <option value="nom" <?php echo $filtres['tri'] === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option> <!-- choix de la liste -->
        </select>
        <label class="checkbox"> <!-- étiquette du champ -->
            <input type="checkbox" name="bio" value="1" <?php echo $filtres['bio'] ? 'checked' : ''; ?> data-autosubmit-change> Bio
        </label>
        <button type="submit" class="btn btn-primary"><?php echo icon('filter', 18); ?> Filtrer</button> <!-- bouton d'envoi -->
    </form> <!-- fin de form -->

    <!-- Filtres actifs, chacun peut être retiré -->
    <div>
        <?php if ($filtres['q']): ?><span class="filter-active">« <?php echo e($filtres['q']); ?> » <a href="<?php echo e(lienSansFiltre('q')); ?>" aria-label="Retirer la recherche"><?php echo icon('x', 14); ?></a></span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php if ($nomCategorie): ?><span class="filter-active"><?php echo e($nomCategorie); ?> <a href="<?php echo e(lienSansFiltre('categorie')); ?>" aria-label="Retirer la catégorie"><?php echo icon('x', 14); ?></a></span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php if ($filtres['bio']): ?><span class="filter-active">Bio <a href="<?php echo e(lienSansFiltre('bio')); ?>" aria-label="Retirer le filtre bio"><?php echo icon('x', 14); ?></a></span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php if ($filtres['saison']): ?><span class="filter-active">De saison <a href="<?php echo e(lienSansFiltre('saison')); ?>" aria-label="Retirer le filtre saison"><?php echo icon('x', 14); ?></a></span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    </div>

    <p class="result-count" aria-live="polite"><?php echo count($produits); ?> produit(s) trouvé(s)</p> <!-- paragraphe -->

    <?php if ($produits): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="grid-produits"> <!-- bloc « grid-produits » -->
            <?php foreach ($produits as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- boucle : un passage par élément de $produits -->
        </div>
    <?php else: ?> <!-- sinon -->
        <div class="empty fade-in"> <!-- bloc « empty » -->
            <span class="ic"><?php echo icon('search', 34); ?></span> <!-- élément « ic » -->
            <h3>Aucun produit ne correspond</h3> <!-- sous-titre -->
            <p>Essayez un autre mot-clé ou retirez un filtre.</p> <!-- paragraphe -->
            <a href="produits.php" class="btn btn-primary">Réinitialiser les filtres</a> <!-- lien en forme de bouton -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
