<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ProduitBoutiqueController.php';  // on charge le contrôleur ProduitBoutiqueController
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/VenteController.php';  // on charge le contrôleur VenteController

$produitC = new ProduitBoutiqueController();  // nouvel objet ProduitBoutiqueController
$venteC = new VenteController();  // nouvel objet VenteController

$nouveautes = $produitC->nouveautes(8);  // on demande au contrôleur : nouveautes()
$nbOffres = config::getConnexion()->query("SELECT COUNT(*) FROM produit WHERE actif = 1")->fetchColumn();  // on récupère une seule valeur
$nbVendeurs = config::getConnexion()->query("SELECT COUNT(*) FROM vendeur")->fetchColumn();  // on récupère une seule valeur
$nbCommandes = config::getConnexion()->query("SELECT COUNT(*) FROM commande")->fetchColumn();  // on récupère une seule valeur

// textes de la bande défilante
$avantages = ['Produits frais', 'Livraison en 72h', 'Gratuite dès 100 DT', 'Paiement à la livraison', 'Suivi de commande', '100% tunisien'];

$pageTitle = "Accueil";  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu"> <!-- contenu principal de la page -->

    <!-- HERO -->
    <section class="hero"> <!-- section « hero » -->
        <span class="blob blob-1"></span> <!-- élément « blob » -->
        <span class="blob blob-2"></span> <!-- élément « blob » -->
        <div class="container hero-grid"> <!-- bloc « container » -->
            <div class="hero-text"> <!-- bloc « hero-text » -->
                <span class="eyebrow fade-in"><?php echo icon('sprout', 16); ?> Du champ à votre table</span> <!-- élément « eyebrow » -->
                <h1 class="fade-in" style="--i:1">Le meilleur de nos fermes, <span>en direct</span></h1> <!-- titre principal -->
                <p class="fade-in" style="--i:2"> <!-- paragraphe -->
                    Achetez huile d'olive, fruits, légumes et produits du terroir directement
                    auprès des agriculteurs tunisiens. Frais, local et au juste prix.
                </p>
                <div class="hero-actions fade-in" style="--i:3"> <!-- bloc « hero-actions » -->
                    <a href="boutique.php" class="btn btn-primary"><?php echo icon('store', 18); ?> Voir les offres</a> <!-- lien en forme de bouton -->
                    <a href="ecommerce.php" class="btn btn-outline">Suivre ma commande</a> <!-- lien en forme de bouton -->
                </div>
                <div class="hero-stats fade-in" style="--i:4"> <!-- bloc « hero-stats » -->
                    <div><strong data-count="<?php echo $nbOffres; ?>">0</strong><span>offres en ligne</span></div>
                    <div><strong data-count="<?php echo $nbVendeurs; ?>">0</strong><span>fermes partenaires</span></div>
                    <div><strong data-count="<?php echo $nbCommandes; ?>">0</strong><span>commandes</span></div>
                </div>
            </div>

            <div class="hero-visual fade-in" style="--i:2"> <!-- bloc « hero-visual » -->
                <div class="hero-img"> <!-- bloc « hero-img » -->
                    <img src="<?php echo IMG_URL; ?>hero.jpg" alt="Champ de blé au coucher du soleil" width="800" height="800"> <!-- image (alt = texte pour l'accessibilité) -->
                </div>
                <div class="float-card one"> <!-- bloc « float-card » -->
                    <span class="ic"><?php echo icon('leaf'); ?></span> <!-- élément « ic » -->
                    <div><strong>100% local</strong>Produits tunisiens</div>
                </div>
                <div class="float-card two"> <!-- bloc « float-card » -->
                    <span class="ic"><?php echo icon('truck'); ?></span> <!-- élément « ic » -->
                    <div><strong>Livraison 72h</strong>Gratuite dès 100 DT</div>
                </div>
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- BANDE DÉFILANTE -->
    <div class="marquee" aria-hidden="true"> <!-- bloc « marquee » -->
        <div class="marquee-track"> <!-- bloc « marquee-track » -->
            <?php for ($k = 0; $k < 2; $k++): foreach ($avantages as $a): ?> <!-- boucle -->
                <span><?php echo icon('leaf', 16); ?> <?php echo e($a); ?></span>
            <?php endforeach; endfor; ?> <!-- fin de la boucle -->
        </div>
    </div>

    <!-- NOUVEAUTÉS -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow">Fraîchement ajoutés</span> <!-- élément « eyebrow » -->
                    <h2>Les dernières offres</h2> <!-- titre de section -->
                    <p>Publiées cette semaine par nos agriculteurs.</p> <!-- paragraphe -->
                </div>
                <a href="boutique.php" class="btn btn-ghost">Tout voir <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
            </div>
            <div class="grid-produits"> <!-- bloc « grid-produits » -->
                <?php foreach ($nouveautes as $i => $p) { include "includes/carte-produit.php"; } ?> <!-- boucle : un passage par élément de $nouveautes -->
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- COMMENT ÇA MARCHE -->
    <section class="section" style="background: var(--sable)"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow">Simple et rapide</span> <!-- élément « eyebrow » -->
                    <h2>Comment ça marche ?</h2> <!-- titre de section -->
                </div>
            </div>
            <div class="steps"> <!-- bloc « steps » -->
                <div class="step reveal" style="--i:0"> <!-- bloc « step » -->
                    <span class="ic"><?php echo icon('search', 26); ?></span> <!-- élément « ic » -->
                    <h3>Choisissez vos produits</h3> <!-- sous-titre -->
                    <p>Parcourez les offres par catégorie, filtrez les produits bio ou cherchez une ferme.</p> <!-- paragraphe -->
                </div>
                <div class="step reveal" style="--i:1"> <!-- bloc « step » -->
                    <span class="ic"><?php echo icon('cart', 26); ?></span> <!-- élément « ic » -->
                    <h3>Commandez en ligne</h3> <!-- sous-titre -->
                    <p>Ajoutez au panier, indiquez votre adresse et payez à la livraison ou par D17.</p> <!-- paragraphe -->
                </div>
                <div class="step reveal" style="--i:2"> <!-- bloc « step » -->
                    <span class="ic"><?php echo icon('truck', 26); ?></span> <!-- élément « ic » -->
                    <h3>Recevez chez vous</h3> <!-- sous-titre -->
                    <p>Suivez votre commande en temps réel. Le vendeur prépare et vous livre en 24 à 72h.</p> <!-- paragraphe -->
                </div>
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- MEILLEURES VENTES -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="promo reveal"> <!-- bloc « promo » -->
                <div>
                    <span class="eyebrow" style="color: var(--or-clair)"><?php echo icon('trophy', 16); ?> Classement</span> <!-- élément « eyebrow » -->
                    <h2>Les produits préférés de nos clients</h2> <!-- titre de section -->
                    <p>Huile d'olive, miel, tomates... Découvrez les produits les plus vendus sur la boutique TERRAQ cette saison.</p> <!-- paragraphe -->
                    <a href="meilleures-ventes.php" class="btn btn-or">Voir les meilleures ventes <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
                </div>
                <img src="<?php echo IMG_URL; ?>etal.jpg" alt="Étal de légumes frais au marché" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
            </div>
        </div>
    </section> <!-- fin de section -->

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
