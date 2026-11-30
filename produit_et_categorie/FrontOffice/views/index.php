<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../controllers/CategorieController.php';
require_once __DIR__ . '/../controllers/ProduitController.php';

$categorieC = new CategorieController();
$produitC = new ProduitController();

$categories = $categorieC->listerCategories();
$deSaison = array_slice($produitC->listerProduits(['saison' => 1]), 0, 4);
$nouveautes = $produitC->derniersProduits(4);
$stats = $produitC->statistiques();
$moisActuel = nomMois(date('n'));

$pageTitle = "Accueil";
$currentPage = 'index';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?>
</head>

<body>

<?php require_once 'includes/spinner.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<main id="contenu">

    <!-- HERO -->
    <section class="hero">
        <span class="blob blob-1"></span>
        <span class="blob blob-2"></span>
        <div class="container hero-grid">
            <div class="hero-text">
                <span class="eyebrow fade-in"><?php echo icon('sprout', 16); ?> Catalogue des produits agricoles</span>
                <h1 class="fade-in" style="--i:1">Toute la récolte tunisienne, <span>bien rangée</span></h1>
                <p class="fade-in" style="--i:2">
                    Fruits, légumes, huile d'olive, épices... Explorez les produits de nos fermes,
                    classés par catégorie, avec leur région d'origine et leur saison.
                </p>
                <div class="hero-actions fade-in" style="--i:3">
                    <a href="categories.php" class="btn btn-primary"><?php echo icon('grid', 18); ?> Explorer les catégories</a>
                    <a href="produits.php?saison=1" class="btn btn-outline"><?php echo icon('sun', 18); ?> De saison en <?php echo $moisActuel; ?></a>
                </div>
                <div class="hero-stats fade-in" style="--i:4">
                    <div><strong data-count="<?php echo count($categories); ?>">0</strong><span>catégories</span></div>
                    <div><strong data-count="<?php echo $stats['visibles']; ?>">0</strong><span>produits</span></div>
                    <div><strong data-count="<?php echo $stats['bio']; ?>">0</strong><span>produits bio</span></div>
                </div>
            </div>

            <div class="hero-visual fade-in" style="--i:2">
                <div class="hero-img">
                    <img src="<?php echo IMG_URL; ?>marche.jpg" alt="Étal de fruits et légumes frais" width="800" height="800">
                </div>
                <div class="float-card one">
                    <span class="ic"><?php echo icon('pin'); ?></span>
                    <div><strong>Origine connue</strong>Région de chaque produit</div>
                </div>
                <div class="float-card two">
                    <span class="ic"><?php echo icon('calendar'); ?></span>
                    <div><strong>Calendrier</strong>Saison de chaque produit</div>
                </div>
            </div>
        </div>
    </section>

    <!-- BANDE DÉFILANTE : noms des catégories -->
    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
            <?php for ($k = 0; $k < 3; $k++): foreach ($categories as $c): ?>
                <span><?php echo icon('leaf', 16); ?> <?php echo e($c['nom']); ?></span>
            <?php endforeach; endfor; ?>
        </div>
    </div>

    <!-- CATÉGORIES -->
    <section class="section">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <span class="eyebrow"><?php echo icon('grid', 16); ?> Catégories</span>
                    <h2>Par où commencer ?</h2>
                    <p>Chaque catégorie a sa couleur : vous la retrouvez sur tous ses produits.</p>
                </div>
                <a href="categories.php" class="btn btn-ghost">Toutes les catégories <?php echo icon('arrow', 18); ?></a>
            </div>
            <div class="cat-grid bento">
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
        </div>
    </section>

    <!-- DE SAISON -->
    <?php if ($deSaison): ?>
    <section class="section" style="background: var(--sable)">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <span class="eyebrow"><?php echo icon('sun', 16); ?> <?php echo $moisActuel; ?></span>
                    <h2>En pleine saison ce mois-ci</h2>
                    <p>Les produits récoltés en ce moment : plus de goût, meilleur prix.</p>
                </div>
                <a href="produits.php?saison=1" class="btn btn-ghost">Tout voir <?php echo icon('arrow', 18); ?></a>
            </div>
            <div class="grid-produits">
                <?php foreach ($deSaison as $i => $p) { include 'includes/carte-produit.php'; } ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- NOUVEAUTÉS -->
    <section class="section">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <span class="eyebrow"><?php echo icon('tag', 16); ?> Nouveautés</span>
                    <h2>Derniers produits ajoutés</h2>
                </div>
                <a href="produits.php" class="btn btn-ghost">Tout le catalogue <?php echo icon('arrow', 18); ?></a>
            </div>
            <div class="grid-produits">
                <?php foreach ($nouveautes as $i => $p) { include 'includes/carte-produit.php'; } ?>
            </div>
        </div>
    </section>

    <!-- APPEL -->
    <section class="section" style="padding-top:0">
        <div class="container">
            <div class="promo reveal">
                <div>
                    <span class="eyebrow" style="color: var(--or-clair)"><?php echo icon('calendar', 16); ?> Calendrier des saisons</span>
                    <h2>Chaque produit a sa saison</h2>
                    <p>Sur chaque fiche produit, un calendrier vous montre les mois où il est récolté, et sa région d'origine.</p>
                    <a href="produits.php" class="btn btn-or">Parcourir le catalogue <?php echo icon('arrow', 18); ?></a>
                </div>
                <img src="<?php echo IMG_URL; ?>champ.jpg" alt="Champ cultivé au printemps" loading="lazy">
            </div>
        </div>
    </section>

</main>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/scripts.php'; ?>

</body>

</html>
