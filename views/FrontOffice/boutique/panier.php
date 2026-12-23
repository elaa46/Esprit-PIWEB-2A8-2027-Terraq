<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ECommerceController.php';  // on charge le contrôleur ECommerceController
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // jeton CSRF

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController

// ----- Actions sur le panier (formulaires POST) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    if (!AuthBoutiqueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {   // le formulaire vient-il de notre site ?
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {        // appel AJAX : réponse JSON
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'message' => 'Session expirée, rechargez la page.', 'count' => $ecommerceC->nombreArticles()]);
            exit;  // on arrête le script
        }
        flash('Session expirée, réessayez.', 'error');                     // formulaire classique : message
        rediriger('panier.php');  // redirection vers une autre page
    }
    $action = $_POST['action'] ?? '';  // valeur envoyée par le formulaire
    $id = (int) ($_POST['idProduit'] ?? 0);  // on lit un nombre entier envoyé par le formulaire
    $ok = true;
    $message = '';

    switch ($action) {  // choix selon la valeur
        case 'ajouter':  // cas « ajouter »
            [$ok, $message] = $ecommerceC->ajouterAuPanier($id, (int) ($_POST['quantite'] ?? 1));
            break;
        case 'modifier':  // cas « modifier »
            $ecommerceC->modifierQuantite($id, $_POST['quantite'] ?? 1);
            break;
        case 'retirer':  // cas « retirer »
            $ecommerceC->retirerDuPanier($id);
            $message = "Produit retiré du panier.";
            break;
        case 'vider':  // cas « vider »
            $ecommerceC->viderPanier();
            $message = "Panier vidé.";
            break;
    }

    // Réponse JSON pour l'ajout en AJAX (main.js)
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok, 'message' => $message, 'count' => $ecommerceC->nombreArticles()]);
        exit;  // on arrête le script
    }

    if ($message) flash($message, $ok ? 'success' : 'error');
    rediriger($action === 'ajouter' && !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'panier.php');  // redirection vers une autre page
}

$panier = $ecommerceC->contenuPanier();  // on demande au contrôleur : contenuPanier()
$manque = max(0, 100 - $panier['sousTotal']);
$pourcentage = min(100, round($panier['sousTotal']));
$toutDispo = !in_array(false, array_column($panier['lignes'], 'disponible'), true);

$pageTitle = "Mon panier";  // titre de l'onglet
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
        <ol class="steps" aria-label="Étapes de la commande"> <!-- étape 1 sur 3 -->
            <li class="current" aria-current="step"><span>1</span> Panier</li>
            <li><span>2</span> Livraison &amp; paiement</li>
            <li><span>3</span> Confirmation</li>
        </ol>
        <h1>Mon panier</h1> <!-- titre principal -->
    </div>

    <?php if (empty($panier['lignes'])): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="empty fade-in"> <!-- bloc « empty » -->
            <span class="ic"><?php echo icon('cart', 34); ?></span> <!-- élément « ic » -->
            <h3>Votre panier est vide</h3> <!-- sous-titre -->
            <p>Découvrez les produits frais de nos agriculteurs.</p> <!-- paragraphe -->
            <a href="boutique.php" class="btn btn-primary"><?php echo icon('store', 18); ?> Aller à la boutique</a> <!-- lien en forme de bouton -->
        </div>
    <?php else: ?> <!-- sinon -->
        <div class="cart-layout"> <!-- bloc « cart-layout » -->
            <div>
                <?php foreach ($panier['lignes'] as $i => $l): ?> <!-- boucle : un passage par élément de $panier['lignes'] -->
                    <div class="cart-item fade-in" style="--i: <?php echo $i; ?>"> <!-- bloc « cart-item » -->
                        <img src="<?php echo IMG_URL . e($l['image']); ?>" alt="<?php echo e($l['nom']); ?>" width="96" height="96"> <!-- image (alt = texte pour l'accessibilité) -->
                        <div>
                            <h3><a href="produit.php?id=<?php echo $l['idProduit']; ?>"><?php echo e($l['nom']); ?></a></h3> <!-- sous-titre -->
                            <span class="unit"><?php echo e($l['ferme']); ?> · <?php echo prix($l['prix']); ?> / <?php echo e($l['unite']); ?></span> <!-- élément « unit » -->
                            <?php if (!$l['disponible']): ?> <!-- affiché seulement si la condition est vraie -->
                                <div class="warn">Plus que <?php echo (int) $l['stock']; ?> en stock, ajustez la quantité.</div> <!-- bloc « warn » -->
                            <?php endif; ?> <!-- fin de la condition -->
                        </div>
                        <div class="cart-item-right"> <!-- bloc « cart-item-right » -->
                            <form action="panier.php" method="post"> <!-- formulaire envoyé en POST -->
                                <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                                <input type="hidden" name="action" value="modifier"> <!-- champ caché -->
                                <input type="hidden" name="idProduit" value="<?php echo $l['idProduit']; ?>"> <!-- champ caché -->
                                <div class="qty" data-autosubmit> <!-- bloc « qty » -->
                                    <button type="button" data-step="-1" aria-label="Diminuer"><?php echo icon('minus', 16); ?></button> <!-- bouton -->
                                    <label for="q<?php echo $l['idProduit']; ?>" class="sr-only">Quantité de <?php echo e($l['nom']); ?></label> <!-- étiquette du champ -->
                                    <input type="number" id="q<?php echo $l['idProduit']; ?>" name="quantite" value="<?php echo $l['quantite']; ?>" min="1" max="<?php echo max(1, $l['stock']); ?>"> <!-- champ de saisie (number) -->
                                    <button type="button" data-step="1" aria-label="Augmenter"><?php echo icon('plus', 16); ?></button> <!-- bouton -->
                                </div>
                            </form> <!-- fin de form -->
                            <div style="display:flex; gap:10px; align-items:center">
                                <strong class="price" style="font-size:1.05rem"><?php echo prix($l['totalLigne']); ?></strong> <!-- texte en gras -->
                                <form action="panier.php" method="post" class="remove-line"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                                    <input type="hidden" name="action" value="retirer"> <!-- champ caché -->
                                    <input type="hidden" name="idProduit" value="<?php echo $l['idProduit']; ?>"> <!-- champ caché -->
                                    <button type="submit" class="btn btn-danger btn-icon" aria-label="Retirer <?php echo e($l['nom']); ?>"><?php echo icon('trash', 18); ?></button> <!-- bouton d'envoi -->
                                </form> <!-- fin de form -->
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?> <!-- fin de la boucle -->

                <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-top:8px">
                    <a href="boutique.php" class="btn btn-ghost"><?php echo icon('back', 18); ?> Continuer mes achats</a> <!-- lien en forme de bouton -->
                    <form action="panier.php" method="post" data-confirm="Vider tout le panier ?"> <!-- formulaire envoyé en POST -->
                        <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                        <input type="hidden" name="action" value="vider"> <!-- champ caché -->
                        <button type="submit" class="btn btn-danger"><?php echo icon('trash', 18); ?> Vider le panier</button> <!-- bouton d'envoi -->
                    </form> <!-- fin de form -->
                </div>
            </div>

            <aside class="card summary fade-in" style="--i:1"> <!-- colonne latérale -->
                <h3>Récapitulatif</h3> <!-- sous-titre -->
                <div class="summary-line"><span>Sous-total (<?php echo $ecommerceC->nombreArticles(); ?> articles)</span><strong><?php echo prix($panier['sousTotal']); ?></strong></div> <!-- bloc « summary-line » -->
                <div class="summary-line"><span>Livraison</span><strong><?php echo $panier['frais'] ? prix($panier['frais']) : 'Gratuite'; ?></strong></div> <!-- bloc « summary-line » -->

                <div class="free-ship"> <!-- bloc « free-ship » -->
                    <?php if ($manque > 0): ?> <!-- affiché seulement si la condition est vraie -->
                        Plus que <strong><?php echo prix($manque); ?></strong> pour la livraison gratuite !
                    <?php else: ?> <!-- sinon -->
                        <?php echo icon('check', 16); ?> Livraison gratuite débloquée
                    <?php endif; ?> <!-- fin de la condition -->
                    <div class="progress"><span style="width: <?php echo $pourcentage; ?>%"></span></div> <!-- bloc « progress » -->
                </div>

                <div class="summary-line summary-total"><span>Total</span><strong><?php echo prix($panier['total']); ?></strong></div> <!-- bloc « summary-line » -->

                <?php if ($toutDispo): ?> <!-- affiché seulement si la condition est vraie -->
                    <a href="commande.php" class="btn btn-primary btn-block" style="margin-top:16px">Passer la commande <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
                <?php else: ?> <!-- sinon -->
                    <button class="btn btn-primary btn-block" style="margin-top:16px" disabled>Ajustez les quantités</button> <!-- bouton -->
                <?php endif; ?> <!-- fin de la condition -->
                <p class="helper" style="text-align:center"><?php echo icon('shield', 14); ?> Paiement sécurisé · Annulation possible avant expédition</p> <!-- paragraphe -->
            </aside> <!-- fin de aside -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
