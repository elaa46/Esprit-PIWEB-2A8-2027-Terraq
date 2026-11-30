<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../controllers/CategorieController.php';
require_once __DIR__ . '/../controllers/ProduitController.php';

$categorieC = new CategorieController();
$produitC = new ProduitController();

// Filtres reçus dans l'URL
$filtres = [
    'q'         => trim($_GET['q'] ?? ''),
    'categorie' => (int) ($_GET['categorie'] ?? 0),
    'tri'       => $_GET['tri'] ?? 'recent',
    'bio'       => isset($_GET['bio']),
    'saison'    => isset($_GET['saison']),
];

$produits = $produitC->listerProduits($filtres);
$categories = $categorieC->listerCategories();

// nom de la catégorie choisie (pour l'étiquette de filtre)
$nomCategorie = '';
foreach ($categories as $c) {
    if ($c['idCategorie'] == $filtres['categorie']) $nomCategorie = $c['nom'];
}

// lien qui retire un seul filtre en gardant les autres
function lienSansFiltre($cle)
{
    $params = $_GET;
    unset($params[$cle]);
    return 'produits.php' . ($params ? '?' . http_build_query($params) : '');
}

$pageTitle = $filtres['saison'] ? "Produits de saison" : "Produits";
$currentPage = $filtres['saison'] ? 'saison' : 'produits';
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
        <?php if ($filtres['saison']): ?>
            <span class="eyebrow"><?php echo icon('sun', 16); ?> <?php echo nomMois(date('n')); ?></span>
            <h1>Produits de saison</h1>
            <p>Les produits récoltés en <?php echo mb_strtolower(nomMois(date('n'))); ?>, selon leur calendrier de saison.</p>
        <?php else: ?>
            <span class="eyebrow"><?php echo icon('basket', 16); ?> Catalogue</span>
            <h1>Tous les produits</h1>
            <p>Cherchez par nom ou par région, filtrez par catégorie.</p>
        <?php endif; ?>
    </div>

    <form class="filters fade-in" style="--i:1" method="get" action="produits.php" role="search">
        <?php if ($filtres['saison']): ?><input type="hidden" name="saison" value="1"><?php endif; ?>
        <div class="search-box">
            <?php echo icon('search', 18); ?>
            <label for="q" class="sr-only">Rechercher</label>
            <input type="search" id="q" name="q" placeholder="Nom du produit, région..." value="<?php echo e($filtres['q']); ?>">
        </div>
        <label for="categorie" class="sr-only">Catégorie</label>
        <select name="categorie" id="categorie" data-autosubmit-change>
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?php echo $c['idCategorie']; ?>" <?php echo $filtres['categorie'] == $c['idCategorie'] ? 'selected' : ''; ?>>
                    <?php echo e($c['nom']); ?> (<?php echo $c['nbProduits']; ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <label for="tri" class="sr-only">Trier par</label>
        <select name="tri" id="tri" data-autosubmit-change>
            <option value="recent" <?php echo $filtres['tri'] === 'recent' ? 'selected' : ''; ?>>Plus récents</option>
            <option value="prix-asc" <?php echo $filtres['tri'] === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option>
            <option value="prix-desc" <?php echo $filtres['tri'] === 'prix-desc' ? 'selected' : ''; ?>>Prix décroissant</option>
            <option value="nom" <?php echo $filtres['tri'] === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option>
        </select>
        <label class="checkbox">
            <input type="checkbox" name="bio" value="1" <?php echo $filtres['bio'] ? 'checked' : ''; ?> data-autosubmit-change> Bio
        </label>
        <button type="submit" class="btn btn-primary"><?php echo icon('filter', 18); ?> Filtrer</button>
    </form>

    <!-- Filtres actifs, chacun peut être retiré -->
    <div>
        <?php if ($filtres['q']): ?><span class="filter-active">« <?php echo e($filtres['q']); ?> » <a href="<?php echo e(lienSansFiltre('q')); ?>" aria-label="Retirer la recherche"><?php echo icon('x', 14); ?></a></span><?php endif; ?>
        <?php if ($nomCategorie): ?><span class="filter-active"><?php echo e($nomCategorie); ?> <a href="<?php echo e(lienSansFiltre('categorie')); ?>" aria-label="Retirer la catégorie"><?php echo icon('x', 14); ?></a></span><?php endif; ?>
        <?php if ($filtres['bio']): ?><span class="filter-active">Bio <a href="<?php echo e(lienSansFiltre('bio')); ?>" aria-label="Retirer le filtre bio"><?php echo icon('x', 14); ?></a></span><?php endif; ?>
        <?php if ($filtres['saison']): ?><span class="filter-active">De saison <a href="<?php echo e(lienSansFiltre('saison')); ?>" aria-label="Retirer le filtre saison"><?php echo icon('x', 14); ?></a></span><?php endif; ?>
    </div>

    <p class="result-count" aria-live="polite"><?php echo count($produits); ?> produit(s) trouvé(s)</p>

    <?php if ($produits): ?>
        <div class="grid-produits">
            <?php foreach ($produits as $i => $p) { include 'includes/carte-produit.php'; } ?>
        </div>
    <?php else: ?>
        <div class="empty fade-in">
            <span class="ic"><?php echo icon('search', 34); ?></span>
            <h3>Aucun produit ne correspond</h3>
            <p>Essayez un autre mot-clé ou retirez un filtre.</p>
            <a href="produits.php" class="btn btn-primary">Réinitialiser les filtres</a>
        </div>
    <?php endif; ?>

</main>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/scripts.php'; ?>

</body>

</html>
