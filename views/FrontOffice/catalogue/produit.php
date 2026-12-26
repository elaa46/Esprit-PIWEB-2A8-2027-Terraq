<?php
require_once __DIR__ . '/../../../config/catalogue.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';  // on charge le contrôleur CategorieController
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';  // on charge le contrôleur ProduitController
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';  // jeton CSRF du bouton favoris
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/FavorisController.php';  // fonctionnalité avancée : favoris

$produitC = new ProduitController();  // nouvel objet ProduitController

// Produit demandé dans l'URL : produit.php?id=5
$produit = $produitC->getProduit((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)
if (!$produit || !$produit['visible']) {
    rediriger('404.php');  // redirection vers une autre page
}

$similaires = $produitC->produitsSimilaires($produit['idCategorie'], $produit['idProduit']);  // on demande au contrôleur : produitsSimilaires()
$moisActuel = (int) date('n');
$deSaison = ProduitController::estDeSaison($produit['moisDebut'], $produit['moisFin'], $moisActuel);

$estFavori = (new FavorisController())->contient($produit['idProduit']);  // déjà dans les favoris ?
$pageTitle = $produit['nom'];  // titre de l'onglet
$currentPage = 'produits';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container" style="--cat: <?php echo e($produit['couleur']); ?>"> <!-- contenu principal de la page -->

    <nav class="breadcrumb page-head" style="padding-bottom:0" aria-label="Fil d'Ariane"> <!-- navigation -->
        <a href="produits.php">Produits</a> /
        <a href="categorie.php?id=<?php echo $produit['idCategorie']; ?>"><?php echo e($produit['nomCategorie']); ?></a> /
        <span><?php echo e($produit['nom']); ?></span>
    </nav> <!-- fin de nav -->

    <section class="product-detail section" style="padding-top:20px"> <!-- section « product-detail » -->
        <div class="detail-img fade-in"> <!-- bloc « detail-img » -->
            <img src="<?php echo IMG_URL . e($produit['image']); ?>" alt="<?php echo e($produit['nom']); ?>" width="700" height="700"> <!-- image (alt = texte pour l'accessibilité) -->
            <?php if ($produit['bio']): ?><span class="tag-bio"><?php echo icon('leaf', 14); ?> BIO</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </div>

        <div class="detail-info"> <!-- bloc « detail-info » -->
            <a href="categorie.php?id=<?php echo $produit['idCategorie']; ?>" class="cat-label fade-in"><?php echo e($produit['nomCategorie']); ?></a> <!-- lien -->
            <h1 class="fade-in" style="--i:1"><?php echo e($produit['nom']); ?></h1> <!-- titre principal -->
            <span class="price fade-in" style="--i:2"><?php echo prix($produit['prix']); ?> <small>/ <?php echo e($produit['unite']); ?></small></span> <!-- élément « price » -->
            <p class="desc fade-in" style="--i:2"><?php echo nl2br(e($produit['description'])); ?></p> <!-- paragraphe -->

            <div class="meta-list fade-in" style="--i:3"> <!-- bloc « meta-list » -->
                <div><span>Origine</span><strong><?php echo icon('pin', 14); ?> <?php echo e($produit['origine']); ?></strong></div>
                <div><span>Disponibilité</span>
                    <strong style="color: <?php echo $produit['stock'] > 0 ? 'var(--vert-700)' : 'var(--rouge)'; ?>"> <!-- texte en gras -->
                        <?php echo $produit['stock'] > 0 ? $produit['stock'] . ' ' . e($produit['unite']) . ' en stock' : 'Rupture de stock'; ?> <!-- valeur affichée par PHP -->
                    </strong>
                </div>
                <div><span>Saison</span><strong><?php echo nomMois($produit['moisDebut']); ?> → <?php echo nomMois($produit['moisFin']); ?></strong></div>
                <div><span>En ce moment</span><strong><?php echo $deSaison ? 'De saison' : 'Hors saison'; ?></strong></div>
            </div>

            <!-- Calendrier de saison : les mois colorés sont ceux de la récolte -->
            <p class="season-legend fade-in" style="--i:4"><?php echo icon('calendar', 14); ?> Calendrier de saison <span class="muted">(le point doré = ce mois-ci)</span></p> <!-- paragraphe -->
            <div class="season fade-in" style="--i:4" aria-label="Saison de <?php echo nomMois($produit['moisDebut']); ?> à <?php echo nomMois($produit['moisFin']); ?>"> <!-- bloc « season » -->
                <?php for ($m = 1; $m <= 12; $m++):
                    $classes = ProduitController::estDeSaison($produit['moisDebut'], $produit['moisFin'], $m) ? 'on' : '';
                    if ($m === $moisActuel) $classes .= ' now'; ?>
                    <span class="<?php echo trim($classes); ?>" style="--m: <?php echo $m; ?>" title="<?php echo nomMois($m); ?>"><?php echo nomMois($m, true); ?></span>
                <?php endfor; ?> <!-- fin de la boucle -->
            </div>

            <div class="hero-actions fade-in" style="--i:5"> <!-- bloc « hero-actions » -->
                <a href="<?php echo e(lienBoutique($produit['nom'])); ?>" class="btn btn-primary"><?php echo icon('basket', 18); ?> Acheter dans la boutique</a> <!-- liaison : ouvre la boutique (module Vente) avec la recherche ?q=nom -->
                <a href="categorie.php?id=<?php echo $produit['idCategorie']; ?>" class="btn btn-ghost"><?php echo icon('grid', 18); ?> Autres <?php echo e(mb_strtolower($produit['nomCategorie'])); ?></a> <!-- lien -->
                <a href="produits.php" class="btn btn-ghost"><?php echo icon('back', 18); ?> Retour au catalogue</a> <!-- lien en forme de bouton -->
                <form method="post" action="favoris.php" style="display:inline"> <!-- fonctionnalité avancée : favoris -->
                    <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                    <input type="hidden" name="idProduit" value="<?php echo $produit['idProduit']; ?>"> <!-- quel produit -->
                    <input type="hidden" name="retour" value="produit.php?id=<?php echo $produit['idProduit']; ?>"> <!-- revenir sur cette fiche -->
                    <button type="submit" class="btn btn-ghost"><?php echo icon('star', 18); ?> <?php echo $estFavori ? 'Retirer des favoris' : 'Ajouter aux favoris'; ?></button>
                </form>
            </div>
        </div>
    </section> <!-- fin de section -->

    <?php if ($similaires): ?> <!-- affiché seulement si la condition est vraie -->
        <section style="padding-bottom: 20px"> <!-- section -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <h2>Dans la même catégorie</h2> <!-- titre de section -->
            </div>
            <div class="grid-produits"> <!-- bloc « grid-produits » -->
                <?php foreach ($similaires as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- boucle : un passage par élément de $similaires -->
            </div>
        </section> <!-- fin de section -->
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
