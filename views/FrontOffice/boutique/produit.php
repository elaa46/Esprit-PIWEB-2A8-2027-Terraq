<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ProduitBoutiqueController.php';  // on charge le contrôleur ProduitBoutiqueController

$produitC = new ProduitBoutiqueController();  // nouvel objet ProduitBoutiqueController
$produit = $produitC->getProduit((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)

if (!$produit || !$produit['actif']) {
    flash("Ce produit n'existe pas ou n'est plus en vente.", 'error');  // message affiché une seule fois sur la page suivante
    rediriger('boutique.php');  // redirection vers une autre page
}

$similaires = $produitC->produitsSimilaires($produit['categorie'], $produit['idProduit']);  // on demande au contrôleur : produitsSimilaires()
$enStock = $produit['stock'] > 0;

// Initiales de la ferme : première lettre du premier mot + première lettre du dernier mot
$mots = explode(' ', $produit['ferme']);
$initiales = mb_substr($mots[0], 0, 1) . mb_substr($mots[count($mots) - 1], 0, 1);
$initiales = mb_strtoupper($initiales);

// « Vus récemment » : on retient ce produit, puis on lit les précédents
$produitC->noterVu($produit['idProduit']);
$vus = $produitC->listerVus($produit['idProduit']);


// Liaison avec le module Produit et Catégorie : adresse de son API JSON (lue par infos-catalogue.js)
$apiCatalogue = terraqUrl('views/FrontOffice/catalogue/api.php');

$pageTitle = $produit['nom'];  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <nav class="breadcrumb page-head" aria-label="Fil d'Ariane"> <!-- navigation -->
        <a href="boutique.php">Boutique</a> /
        <span><?php echo e($produit['nom']); ?></span>
    </nav> <!-- fin de nav -->

    <section class="product-detail section"> <!-- section « product-detail » -->
        <div class="detail-img fade-in"> <!-- bloc « detail-img » -->
            <img src="<?php echo IMG_URL . e($produit['image']); ?>" alt="<?php echo e($produit['nom']); ?>" width="700" height="700"> <!-- image (alt = texte pour l'accessibilité) -->
            <?php if ($produit['bio']): ?><span class="tag-bio"><?php echo icon('leaf', 14); ?> BIO</span><?php endif; ?>
            <?php $p = $produit; include 'includes/bouton-favori.php'; ?> <!-- cœur : ajouter aux favoris -->
        </div>

        <div class="detail-info"> <!-- bloc « detail-info » -->
            <span class="eyebrow fade-in"><?php echo e($produit['categorie']); ?></span> <!-- élément « eyebrow » -->
            <h1 class="fade-in delai-1"><?php echo e($produit['nom']); ?></h1> <!-- titre principal -->
            <span class="price fade-in delai-2"><?php echo prix($produit['prix']); ?> <small>/ <?php echo e($produit['unite']); ?></small></span> <!-- élément « price » -->
            <p class="desc fade-in delai-2"><?php echo nl2br(e($produit['description'])); ?></p> <!-- paragraphe -->

            <div class="meta-list fade-in delai-3"> <!-- bloc « meta-list » -->
                <div><span>Disponibilité</span>
                    <strong class="<?php echo $enStock ? 'texte-ok' : 'texte-rupture'; ?>"> <!-- texte en gras -->
                        <?php echo $enStock ? $produit['stock'] . ' ' . e($produit['unite']) . ' en stock' : 'Épuisé'; ?> <!-- valeur affichée par PHP -->
                    </strong>
                </div>
                <div><span>Origine</span><strong><?php echo e($produit['ville']); ?>, Tunisie</strong></div>
                <div><span>Livraison</span><strong>24 à 72h</strong></div>
                <div><span>Paiement</span><strong>Carte, D17, virement ou à la livraison</strong></div>
            </div>

            <?php if ($enStock): ?> <!-- affiché seulement si la condition est vraie -->
                <form action="panier.php" method="post" class="buy-row ajax-cart fade-in delai-4"> <!-- formulaire envoyé en POST -->
                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                    <input type="hidden" name="action" value="ajouter"> <!-- champ caché -->
                    <input type="hidden" name="idProduit" value="<?php echo $produit['idProduit']; ?>"> <!-- champ caché -->
                    <div class="qty"> <!-- bloc « qty » -->
                        <button type="button" data-step="-1" aria-label="Diminuer la quantité"><?php echo icon('minus', 18); ?></button> <!-- bouton -->
                        <label for="quantite" class="sr-only">Quantité</label> <!-- étiquette du champ -->
                        <input type="number" id="quantite" name="quantite" value="1" min="1" max="<?php echo $produit['stock']; ?>"> <!-- champ de saisie (number) -->
                        <button type="button" data-step="1" aria-label="Augmenter la quantité"><?php echo icon('plus', 18); ?></button> <!-- bouton -->
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo icon('cart', 18); ?> Ajouter au panier</button> <!-- bouton d'envoi -->
                </form> <!-- fin de form -->
            <?php else: ?> <!-- sinon -->
                <div class="alert alert-error"><?php echo icon('clock', 18); ?> Ce produit sera bientôt de retour. Revenez plus tard !</div> <!-- bloc « alert » -->
            <?php endif; ?> <!-- fin de la condition -->

            <div class="seller-box fade-in delai-5"> <!-- bloc « seller-box » -->
                <span class="avatar"><?php echo e($initiales); ?></span> <!-- élément « avatar » -->
                <div>
                    <strong><?php echo e($produit['ferme']); ?></strong><br> <!-- texte en gras -->
                    <span class="muted"><?php echo icon('pin', 14); ?> <?php echo e($produit['ville']); ?> · Vendu par <?php echo e($produit['nomVendeur']); ?></span> <!-- élément « muted » -->
                </div>
            </div>

            <!-- Liaison : encadré « Infos du catalogue », caché au départ.
                 infos-catalogue.js appelle l'API du module Produit et Catégorie et le remplit.
                 Si l'API ne répond pas ou ne connaît pas le produit, il reste caché : la boutique marche seule. -->
            <?php if (terraqModuleInstalle('catalogue')): ?> <!-- seulement si le module Catalogue est déposé -->
                <aside class="terraq-encadre" data-infos-catalogue data-api="<?php echo e($apiCatalogue); ?>" data-nom="<?php echo e($produit['nom']); ?>" aria-labelledby="titre-infos-catalogue" hidden></aside>
            <?php endif; ?> <!-- fin de la condition -->
        </div>
    </section> <!-- fin de section -->

    <?php if ($similaires): ?> <!-- affiché seulement si la condition est vraie -->
        <section class="bloc-similaires"> <!-- section -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <h2>Vous aimerez aussi</h2> <!-- titre de section -->
            </div>
            <div class="grid-produits"> <!-- bloc « grid-produits » -->
                <?php foreach ($similaires as $i => $p) { include "includes/carte-produit.php"; } ?> <!-- boucle : un passage par élément de $similaires -->
            </div>
        </section> <!-- fin de section -->
    <?php endif; ?> <!-- fin de la condition -->

    <?php if ($vus): ?>
        <section class="bloc-similaires">
            <div class="section-head reveal">
                <h2>Vus récemment</h2>
            </div>
            <div class="grid-produits">
                <?php foreach ($vus as $i => $p) { include "includes/carte-produit.php"; } ?>
            </div>
        </section>
    <?php endif; ?>
</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->
<script src="<?php echo ASSETS_URL; ?>js/infos-catalogue.js?v=<?php echo filemtime(__DIR__ . '/../../../assets/boutique/js/infos-catalogue.js'); ?>"></script> <!-- liaison avec le catalogue (fichier .js : la CSP interdit le JS inline) -->

</body>

</html>
