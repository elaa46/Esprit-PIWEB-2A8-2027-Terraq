<?php
require_once __DIR__ . '/../../../config/catalogue.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php';  // on charge le contrôleur CategorieController
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';  // on charge le contrôleur ProduitController

$categorieC = new CategorieController();  // nouvel objet CategorieController
$produitC = new ProduitController();  // nouvel objet ProduitController

$categories = $categorieC->listerCategories();  // on demande au contrôleur : listerCategories()
$deSaison = array_slice($produitC->listerProduits(['saison' => 1]), 0, 4);
$nouveautes = $produitC->derniersProduits(4);  // on demande au contrôleur : derniersProduits()
$stats = $produitC->statistiques();  // on demande au contrôleur : statistiques()
$moisActuel = nomMois(date('n'));

$pageTitle = "Accueil";  // titre de l'onglet
$currentPage = 'index';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu"> <!-- contenu principal de la page -->

    <!-- HERO -->
    <section class="hero"> <!-- section « hero » -->
        <span class="blob blob-1"></span> <!-- élément « blob » -->
        <span class="blob blob-2"></span> <!-- élément « blob » -->
        <div class="container hero-grid"> <!-- bloc « container » -->
            <div class="hero-text"> <!-- bloc « hero-text » -->
                <span class="eyebrow fade-in"><?php echo icon('sprout', 16); ?> Catalogue des produits agricoles</span> <!-- élément « eyebrow » -->
                <h1 class="fade-in" style="--i:1">Toute la récolte tunisienne, <span>bien rangée</span></h1> <!-- titre principal -->
                <p class="fade-in" style="--i:2"> <!-- paragraphe -->
                    Fruits, légumes, huile d'olive, épices... Explorez les produits de nos fermes,
                    classés par catégorie, avec leur région d'origine et leur saison.
                </p>
                <div class="hero-actions fade-in" style="--i:3"> <!-- bloc « hero-actions » -->
                    <a href="categories.php" class="btn btn-primary"><?php echo icon('grid', 18); ?> Explorer les catégories</a> <!-- lien en forme de bouton -->
                    <a href="produits.php?saison=1" class="btn btn-outline"><?php echo icon('sun', 18); ?> De saison en <?php echo $moisActuel; ?></a> <!-- lien en forme de bouton -->
                </div>
                <div class="hero-stats fade-in" style="--i:4"> <!-- bloc « hero-stats » -->
                    <div><strong data-count="<?php echo count($categories); ?>">0</strong><span>catégories</span></div>
                    <div><strong data-count="<?php echo $stats['visibles']; ?>">0</strong><span>produits</span></div>
                    <div><strong data-count="<?php echo $stats['bio']; ?>">0</strong><span>produits bio</span></div>
                </div>
            </div>

            <div class="hero-visual fade-in" style="--i:2"> <!-- bloc « hero-visual » -->
                <div class="hero-img"> <!-- bloc « hero-img » -->
                    <img src="<?php echo IMG_URL; ?>marche.jpg" alt="Étal de fruits et légumes frais" width="800" height="800"> <!-- image (alt = texte pour l'accessibilité) -->
                </div>
                <div class="float-card one"> <!-- bloc « float-card » -->
                    <span class="ic"><?php echo icon('pin'); ?></span> <!-- élément « ic » -->
                    <div><strong>Origine connue</strong>Région de chaque produit</div>
                </div>
                <div class="float-card two"> <!-- bloc « float-card » -->
                    <span class="ic"><?php echo icon('calendar'); ?></span> <!-- élément « ic » -->
                    <div><strong>Calendrier</strong>Saison de chaque produit</div>
                </div>
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- BANDE DÉFILANTE : noms des catégories -->
    <div class="marquee" aria-hidden="true"> <!-- bloc « marquee » -->
        <div class="marquee-track"> <!-- bloc « marquee-track » -->
            <?php for ($k = 0; $k < 3; $k++): foreach ($categories as $c): ?> <!-- boucle -->
                <span><?php echo icon('leaf', 16); ?> <?php echo e($c['nom']); ?></span>
            <?php endforeach; endfor; ?> <!-- fin de la boucle -->
        </div>
    </div>

    <!-- CATÉGORIES -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow"><?php echo icon('grid', 16); ?> Catégories</span> <!-- élément « eyebrow » -->
                    <h2>Par où commencer ?</h2> <!-- titre de section -->
                    <p>Chaque catégorie a sa couleur : vous la retrouvez sur tous ses produits.</p> <!-- paragraphe -->
                </div>
                <a href="categories.php" class="btn btn-ghost">Toutes les catégories <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
            </div>
            <div class="cat-grid bento"> <!-- bloc « cat-grid » -->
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
        </div>
    </section> <!-- fin de section -->

    <!-- DE SAISON -->
    <?php if ($deSaison): ?> <!-- affiché seulement si la condition est vraie -->
    <section class="section" style="background: var(--sable)"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow"><?php echo icon('sun', 16); ?> <?php echo $moisActuel; ?></span> <!-- élément « eyebrow » -->
                    <h2>En pleine saison ce mois-ci</h2> <!-- titre de section -->
                    <p>Les produits récoltés en ce moment : plus de goût, meilleur prix.</p> <!-- paragraphe -->
                </div>
                <a href="produits.php?saison=1" class="btn btn-ghost">Tout voir <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
            </div>
            <div class="grid-produits"> <!-- bloc « grid-produits » -->
                <?php foreach ($deSaison as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- boucle : un passage par élément de $deSaison -->
            </div>
        </div>
    </section> <!-- fin de section -->
    <?php endif; ?> <!-- fin de la condition -->

    <!-- NOUVEAUTÉS -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow"><?php echo icon('tag', 16); ?> Nouveautés</span> <!-- élément « eyebrow » -->
                    <h2>Derniers produits ajoutés</h2> <!-- titre de section -->
                </div>
                <a href="produits.php" class="btn btn-ghost">Tout le catalogue <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
            </div>
            <div class="grid-produits"> <!-- bloc « grid-produits » -->
                <?php foreach ($nouveautes as $i => $p) { include 'includes/carte-produit.php'; } ?> <!-- boucle : un passage par élément de $nouveautes -->
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- APPEL -->
    <section class="section" style="padding-top:0"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="promo reveal"> <!-- bloc « promo » -->
                <div>
                    <span class="eyebrow" style="color: var(--or-clair)"><?php echo icon('calendar', 16); ?> Calendrier des saisons</span> <!-- élément « eyebrow » -->
                    <h2>Chaque produit a sa saison</h2> <!-- titre de section -->
                    <p>Sur chaque fiche produit, un calendrier vous montre les mois où il est récolté, et sa région d'origine.</p> <!-- paragraphe -->
                    <a href="produits.php" class="btn btn-or">Parcourir le catalogue <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
                </div>
                <img src="<?php echo IMG_URL; ?>champ.jpg" alt="Champ cultivé au printemps" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
            </div>
        </div>
    </section> <!-- fin de section -->

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
