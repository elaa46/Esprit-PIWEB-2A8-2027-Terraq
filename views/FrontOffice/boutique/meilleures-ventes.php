<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/VenteController.php';  // on charge le contrôleur VenteController

$venteC = new VenteController();  // nouvel objet VenteController
$top = $venteC->meilleuresVentes(10);  // on demande au contrôleur : meilleuresVentes()
$vendeurs = $venteC->meilleursVendeurs();  // on demande au contrôleur : meilleursVendeurs()
$maxVendu = 1;
if ($top) {
    $maxVendu = $top[0]['totalVendu'];                                // la liste est triée : le premier est le maximum
}

// ordre du podium : 2e - 1er - 3e
$podium = [];                                                         // [place - 1 => produit]
if (isset($top[1])) {
    $podium[1] = $top[1];
}
if (isset($top[0])) {
    $podium[0] = $top[0];
}
if (isset($top[2])) {
    $podium[2] = $top[2];
}

$pageTitle = "Top ventes";  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <div class="page-head fade-in"> <!-- bloc « page-head » -->
        <span class="eyebrow"><?php echo icon('trophy', 16); ?> Classement</span> <!-- élément « eyebrow » -->
        <h1>Les meilleures ventes</h1> <!-- titre principal -->
        <p>Les produits préférés des clients TERRAQ, calculés à partir des ventes réelles.</p> <!-- paragraphe -->
    </div>

    <?php if (!$top): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="empty"><span class="ic"><?php echo icon('trophy', 34); ?></span><h3>Pas encore de ventes</h3><p>Le classement apparaîtra après les premières commandes.</p></div> <!-- bloc « empty » -->
    <?php else: ?> <!-- sinon -->

        <div class="podium"> <!-- bloc « podium » -->
            <?php foreach ($podium as $k => $p): ?> <!-- boucle : un passage par élément de $podium -->
                <a href="produit.php?id=<?php echo $p['idProduit']; ?>" class="podium-item rank-<?php echo $k + 1; ?> fade-in"> <!-- lien -->
                    <span class="rank"><?php echo $k + 1; ?></span> <!-- élément « rank » -->
                    <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="<?php echo e($p['nom']); ?>" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
                    <h3><?php echo e($p['nom']); ?></h3> <!-- sous-titre -->
                    <p class="muted"><?php echo (int) $p['totalVendu']; ?> <?php echo e($p['unite']); ?> vendus · <?php echo e($p['ferme']); ?></p> <!-- texte secondaire -->
                    <span class="price"><?php echo prix($p['prix']); ?></span> <!-- élément « price » -->
                </a>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>

        <h2 class="titre-liste reveal">Top 10</h2> <!-- titre de section -->
        <div class="rank-list"> <!-- bloc « rank-list » -->
            <?php foreach ($top as $k => $p): ?> <!-- boucle : un passage par élément de $top -->
                <div class="rank-row reveal delai-<?php echo $k % 5; ?>"> <!-- bloc « rank-row » -->
                    <span class="num">#<?php echo $k + 1; ?></span> <!-- élément « num » -->
                    <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
                    <div>
                        <h3><a href="produit.php?id=<?php echo $p['idProduit']; ?>"><?php echo e($p['nom']); ?></a></h3> <!-- sous-titre -->
                        <span class="muted"><?php echo e($p['categorie']); ?> · <?php echo (int) $p['totalVendu']; ?> <?php echo e($p['unite']); ?> vendus</span> <!-- élément « muted » -->
                    </div>
                    <div class="bar-track" title="<?php echo (int) $p['totalVendu']; ?> vendus"> <!-- bloc « bar-track » -->
                        <span class="largeur-<?php echo pourcentage($p['totalVendu'], $maxVendu); ?>"></span>
                    </div>
                    <form action="panier.php" method="post" class="ajax-cart"> <!-- formulaire envoyé en POST -->
                        <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                        <input type="hidden" name="action" value="ajouter"> <!-- champ caché -->
                        <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>"> <!-- champ caché -->
                        <button type="submit" class="add-btn" aria-label="Ajouter <?php echo e($p['nom']); ?> au panier" <?php echo $p['stock'] > 0 ? '' : 'disabled'; ?>><?php echo icon('plus', 22); ?></button> <!-- bouton d'envoi -->
                    </form> <!-- fin de form -->
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>

        <?php if ($vendeurs): ?> <!-- affiché seulement si la condition est vraie -->
            <section class="section"> <!-- section « section » -->
                <div class="section-head reveal"><div><span class="eyebrow">Fermes à l'honneur</span><h2>Meilleurs vendeurs</h2></div></div> <!-- bloc « section-head » -->
                <div class="sellers"> <!-- bloc « sellers » -->
                    <?php foreach ($vendeurs as $k => $v): ?> <!-- boucle : un passage par élément de $vendeurs -->
                        <div class="seller-card reveal delai-<?php echo $k; ?>"> <!-- bloc « seller-card » -->
                            <span class="avatar"><?php echo e(mb_substr($v['ferme'], 0, 1)); ?></span> <!-- élément « avatar » -->
                            <div>
                                <h3><?php echo e($v['ferme']); ?></h3> <!-- sous-titre -->
                                <span class="muted"><?php echo icon('pin', 14); ?> <?php echo e($v['ville']); ?> · <?php echo (int) $v['commandes']; ?> commande(s)</span> <!-- élément « muted » -->
                            </div>
                        </div>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </div>
            </section> <!-- fin de section -->
        <?php endif; ?> <!-- fin de la condition -->

    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
