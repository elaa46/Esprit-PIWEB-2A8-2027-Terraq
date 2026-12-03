<?php
require_once __DIR__ . '/../../config.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../controllers/ECommerceController.php';  // on charge le contrôleur ECommerceController

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController
$reference = $_GET['ref'] ?? '';  // valeur lue dans l'adresse (?...=)

// on n'affiche la confirmation qu'au visiteur qui a passé la commande
if (!in_array($reference, $_SESSION['mesCommandes'] ?? [], true) || !($commande = $ecommerceC->getCommande($reference))) {
    rediriger('ecommerce.php');  // redirection vers une autre page
}
$lignes = $ecommerceC->lignesCommande($commande['idCommande']);  // on demande au contrôleur : lignesCommande()

$pageTitle = "Commande confirmée";  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container section"> <!-- contenu principal de la page -->

    <div class="success-box"> <!-- bloc « success-box » -->
        <div class="check-anim"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div> <!-- bloc « check-anim » -->
        <h1 class="fade-in" style="--i:2">Merci <?php echo e(explode(' ', $commande['nomClient'])[0]); ?> !</h1> <!-- titre principal -->
        <p class="muted fade-in" style="--i:3">Votre commande a bien été enregistrée. Les vendeurs vont la préparer.</p> <!-- paragraphe -->
        <div class="ref-box fade-in" style="--i:4"><?php echo e($commande['reference']); ?></div> <!-- bloc « ref-box » -->

        <div class="card fade-in" style="--i:5; text-align:left; margin-top:16px"> <!-- bloc « card » -->
            <?php foreach ($lignes as $l): ?> <!-- boucle : un passage par élément de $lignes -->
                <div class="mini-line"> <!-- bloc « mini-line » -->
                    <img src="<?php echo IMG_URL . e($l['image']); ?>" alt="" width="52" height="52"> <!-- image (alt = texte pour l'accessibilité) -->
                    <div><?php echo e($l['nom']); ?><br><small><?php echo $l['quantite']; ?> × <?php echo prix($l['prixUnitaire']); ?> · <?php echo e($l['ferme']); ?></small></div>
                    <strong><?php echo prix($l['montant']); ?></strong> <!-- texte en gras -->
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
            <div class="summary-line" style="margin-top:8px"><span>Livraison à</span><strong><?php echo e($commande['adresseLivraison'] . ', ' . $commande['ville']); ?></strong></div> <!-- bloc « summary-line » -->
            <div class="summary-line"><span>Paiement</span><strong><?php echo e($commande['modePaiement']); ?></strong></div> <!-- bloc « summary-line » -->
            <div class="summary-line summary-total"><span>Total</span><strong><?php echo prix($commande['total']); ?></strong></div> <!-- bloc « summary-line » -->
        </div>

        <div class="hero-actions fade-in" style="--i:6; justify-content:center; margin-top:28px"> <!-- bloc « hero-actions » -->
            <a href="ecommerce.php" class="btn btn-primary"><?php echo icon('package', 18); ?> Suivre ma commande</a> <!-- lien en forme de bouton -->
            <a href="facture.php?ref=<?php echo urlencode($commande['reference']); ?>&amp;dl=1" class="btn btn-ghost"><?php echo icon('receipt', 18); ?> Télécharger la facture</a> <!-- fonctionnalité avancée -->
            <a href="boutique.php" class="btn btn-ghost">Continuer mes achats</a> <!-- lien en forme de bouton -->
        </div>
    </div>

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
