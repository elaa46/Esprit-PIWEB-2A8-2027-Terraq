<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/../controllers/CategorieController.php';
require_once __DIR__ . '/../controllers/ProduitController.php';

$produitC = new ProduitController();

// Produit demandé dans l'URL : produit.php?id=5
$produit = $produitC->getProduit((int) ($_GET['id'] ?? 0));
if (!$produit || !$produit['visible']) {
    rediriger('404.php');
}

$similaires = $produitC->produitsSimilaires($produit['idCategorie'], $produit['idProduit']);
$moisActuel = (int) date('n');
$deSaison = Produit::estDeSaison($produit['moisDebut'], $produit['moisFin'], $moisActuel);

$pageTitle = $produit['nom'];
$currentPage = 'produits';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?>
</head>

<body>

<?php require_once 'includes/spinner.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<main id="contenu" class="container" style="--cat: <?php echo e($produit['couleur']); ?>">

    <nav class="breadcrumb page-head" style="padding-bottom:0" aria-label="Fil d'Ariane">
        <a href="produits.php">Produits</a> /
        <a href="categorie.php?id=<?php echo $produit['idCategorie']; ?>"><?php echo e($produit['nomCategorie']); ?></a> /
        <span><?php echo e($produit['nom']); ?></span>
    </nav>

    <section class="product-detail section" style="padding-top:20px">
        <div class="detail-img fade-in">
            <img src="<?php echo IMG_URL . e($produit['image']); ?>" alt="<?php echo e($produit['nom']); ?>" width="700" height="700">
            <?php if ($produit['bio']): ?><span class="tag-bio"><?php echo icon('leaf', 14); ?> BIO</span><?php endif; ?>
        </div>

        <div class="detail-info">
            <a href="categorie.php?id=<?php echo $produit['idCategorie']; ?>" class="cat-label fade-in"><?php echo e($produit['nomCategorie']); ?></a>
            <h1 class="fade-in" style="--i:1"><?php echo e($produit['nom']); ?></h1>
            <span class="price fade-in" style="--i:2"><?php echo prix($produit['prix']); ?> <small>/ <?php echo e($produit['unite']); ?></small></span>
            <p class="desc fade-in" style="--i:2"><?php echo nl2br(e($produit['description'])); ?></p>

            <div class="meta-list fade-in" style="--i:3">
                <div><span>Origine</span><strong><?php echo icon('pin', 14); ?> <?php echo e($produit['origine']); ?></strong></div>
                <div><span>Disponibilité</span>
                    <strong style="color: <?php echo $produit['stock'] > 0 ? 'var(--vert-700)' : 'var(--rouge)'; ?>">
                        <?php echo $produit['stock'] > 0 ? $produit['stock'] . ' ' . e($produit['unite']) . ' en stock' : 'Rupture de stock'; ?>
                    </strong>
                </div>
                <div><span>Saison</span><strong><?php echo nomMois($produit['moisDebut']); ?> → <?php echo nomMois($produit['moisFin']); ?></strong></div>
                <div><span>En ce moment</span><strong><?php echo $deSaison ? 'De saison' : 'Hors saison'; ?></strong></div>
            </div>

            <!-- Calendrier de saison : les mois colorés sont ceux de la récolte -->
            <p class="season-legend fade-in" style="--i:4"><?php echo icon('calendar', 14); ?> Calendrier de saison <span class="muted">(le point doré = ce mois-ci)</span></p>
            <div class="season fade-in" style="--i:4" aria-label="Saison de <?php echo nomMois($produit['moisDebut']); ?> à <?php echo nomMois($produit['moisFin']); ?>">
                <?php for ($m = 1; $m <= 12; $m++):
                    $classes = Produit::estDeSaison($produit['moisDebut'], $produit['moisFin'], $m) ? 'on' : '';
                    if ($m === $moisActuel) $classes .= ' now'; ?>
                    <span class="<?php echo trim($classes); ?>" style="--m: <?php echo $m; ?>" title="<?php echo nomMois($m); ?>"><?php echo nomMois($m, true); ?></span>
                <?php endfor; ?>
            </div>

            <div class="hero-actions fade-in" style="--i:5">
                <a href="categorie.php?id=<?php echo $produit['idCategorie']; ?>" class="btn btn-primary"><?php echo icon('grid', 18); ?> Autres <?php echo e(mb_strtolower($produit['nomCategorie'])); ?></a>
                <a href="produits.php" class="btn btn-ghost"><?php echo icon('back', 18); ?> Retour au catalogue</a>
            </div>
        </div>
    </section>

    <?php if ($similaires): ?>
        <section style="padding-bottom: 20px">
            <div class="section-head reveal">
                <h2>Dans la même catégorie</h2>
            </div>
            <div class="grid-produits">
                <?php foreach ($similaires as $i => $p) { include 'includes/carte-produit.php'; } ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/scripts.php'; ?>

</body>

</html>
