<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ECommerceController.php';  // on charge le contrôleur ECommerceController

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController
$reference = $_GET['ref'] ?? '';  // valeur lue dans l'adresse (?...=)

// on n'affiche la confirmation qu'au visiteur qui a passé la commande
$mesCommandes = $_SESSION['mesCommandes'] ?? [];                      // références passées par ce visiteur
if (!in_array($reference, $mesCommandes)) {
    rediriger('ecommerce.php');
}
$commande = $ecommerceC->getCommande($reference);
if (!$commande) {                                                     // supprimée entre-temps
    rediriger('ecommerce.php');
}
$prenom = explode(' ', $commande['nomClient'])[0];                    // premier mot du nom
$paiement = $_SESSION['paiementResume'][$reference] ?? $commande['modePaiement']; // ex : Visa •••• 4242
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
        <ol class="steps steps-centre" aria-label="Étapes de la commande"> <!-- étape 3 sur 3 -->
            <li class="done"><span><?php echo icon('check', 14); ?></span> Panier</li>
            <li class="done"><span><?php echo icon('check', 14); ?></span> Livraison &amp; paiement</li>
            <li class="current" aria-current="step"><span>3</span> Confirmation</li>
        </ol>
        <div class="check-anim"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div> <!-- bloc « check-anim » -->
        <h1 class="fade-in delai-2">Merci <?php echo e($prenom); ?> !</h1> <!-- titre principal -->
        <p class="muted fade-in delai-3">Votre commande a bien été enregistrée. Les vendeurs vont la préparer.</p> <!-- paragraphe -->
        <div class="ref-box fade-in delai-4"><?php echo e($commande['reference']); ?></div> <!-- bloc « ref-box » -->

        <div class="card fade-in delai-5 recu"> <!-- bloc « card » -->
            <?php foreach ($lignes as $l): ?> <!-- boucle : un passage par élément de $lignes -->
                <div class="mini-line"> <!-- bloc « mini-line » -->
                    <img src="<?php echo IMG_URL . e($l['image']); ?>" alt="" width="52" height="52"> <!-- image (alt = texte pour l'accessibilité) -->
                    <div><?php echo e($l['nom']); ?><br><small><?php echo $l['quantite']; ?> × <?php echo prix($l['prixUnitaire']); ?> · <?php echo e($l['ferme']); ?></small></div>
                    <strong><?php echo prix($l['montant']); ?></strong> <!-- texte en gras -->
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
            <div class="summary-line marge-haut-petite"><span>Livraison à</span><strong><?php echo e($commande['adresseLivraison'] . ', ' . $commande['ville']); ?></strong></div> <!-- bloc « summary-line » -->
            <div class="summary-line"><span>Paiement</span><strong><?php echo e($paiement); ?></strong></div> <!-- résumé gardé en session (ex : Visa •••• 4242), jamais le numéro complet -->
            <div class="summary-line summary-total"><span>Total</span><strong><?php echo prix($commande['total']); ?></strong></div> <!-- bloc « summary-line » -->
        </div>

        <!-- La suite dépend du mode de paiement choisi -->
        <div class="next-box fade-in delai-6">
            <?php if ($commande['modePaiement'] === 'Virement bancaire'): ?>
                <h2><?php echo icon('bank', 20); ?> Il reste à faire le virement</h2>
                <p>Virez <strong><?php echo prix($commande['total']); ?></strong> sur ce RIB (exemple de démonstration) :</p>
                <strong class="rib-value"><?php echo e(ECommerceController::RIB_BOUTIQUE); ?></strong>
                <p>Motif du virement : <strong><?php echo e($commande['reference']); ?></strong>. La commande est préparée dès réception.</p>
            <?php elseif ($commande['modePaiement'] === 'D17 / e-Dinar'): ?>
                <h2><?php echo icon('phone', 20); ?> Validez le paiement dans D17</h2>
                <p>Une demande de <strong><?php echo prix($commande['total']); ?></strong> vous attend dans l'application D17. Validez-la avec votre code.</p>
            <?php elseif ($commande['modePaiement'] === 'Carte bancaire'): ?>
                <h2><?php echo icon('check', 20); ?> Paiement accepté</h2>
                <p>Votre carte a été débitée de <strong><?php echo prix($commande['total']); ?></strong> (simulation). La ferme prépare votre colis.</p>
            <?php else: ?>
                <h2><?php echo icon('cash', 20); ?> Paiement à la réception</h2>
                <p>Préparez <strong><?php echo prix($commande['total']); ?></strong> en espèces pour le livreur. Il vous appelle avant de passer.</p>
            <?php endif; ?>
        </div>

        <div class="hero-actions actions-centre fade-in delai-6"> <!-- bloc « hero-actions » -->
            <a href="ecommerce.php" class="btn btn-primary"><?php echo icon('package', 18); ?> Suivre ma commande</a> <!-- lien en forme de bouton -->
            <button type="button" class="btn btn-ghost" data-imprimer><?php echo icon('print', 18); ?> Imprimer le reçu</button>
            <a href="boutique.php" class="btn btn-ghost">Continuer mes achats</a> <!-- lien en forme de bouton -->
        </div>
    </div>

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
