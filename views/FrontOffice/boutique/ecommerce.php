<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ECommerceController.php';  // on charge le contrôleur ECommerceController
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // jeton CSRF

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController

// Compte TERRAQ connecté : ses commandes s'affichent directement, sans retaper l'e-mail
$compte = terraqCompte();                                              // null si visiteur
if ($compte) {
    $_SESSION['emailClient'] = $compte['email'];                       // même e-mail que pour annuler / modifier une commande
}

// Annulation d'une commande par le client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'annuler') {  // le formulaire a été envoyé
    if (!AuthBoutiqueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {   // contrôle CSRF
        flash('Session expirée, réessayez.', 'error');  // message affiché une seule fois sur la page suivante
        rediriger('ecommerce.php');  // redirection vers une autre page
    }
    $email = $_SESSION['emailClient'] ?? '';
    if ($ecommerceC->annulerParClient($_POST['reference'] ?? '', $email)) {
        flash("Commande annulée. Les produits ont été remis en stock.");  // message affiché une seule fois sur la page suivante
    } else {  // sinon
        flash("Cette commande ne peut plus être annulée.", 'error');  // message affiché une seule fois sur la page suivante
    }
    rediriger('ecommerce.php');  // redirection vers une autre page
}

// Recherche des commandes par e-mail
$erreur = '';
if (!$compte && isset($_GET['email'])) {                              // recherche par e-mail : seulement pour un visiteur
    $email = trim($_GET['email']);  // valeur lue dans l'adresse (?...=)
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {  // vérifie le format de l'e-mail
        $_SESSION['emailClient'] = $email;  // on garde « emailClient » dans la session
    } else {  // sinon
        $erreur = "Adresse e-mail invalide.";
    }
}
$email = $_SESSION['emailClient'] ?? '';
$commandes = [];
if ($email !== '') {
    $commandes = $ecommerceC->commandesParEmail($email);
}

$etapes = ['En attente', 'Confirmée', 'Expédiée', 'Livrée'];

$pageTitle = "Mes commandes";  // titre de l'onglet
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
        <span class="eyebrow"><?php echo icon('package', 16); ?> E-Commerce</span> <!-- élément « eyebrow » -->
        <h1>Mes commandes</h1> <!-- titre principal -->
        <?php if ($compte): ?> <!-- connecté : pas de formulaire, on sait déjà qui il est -->
            <p class="from-account"><?php echo icon('user', 16); ?> Les commandes de votre compte TERRAQ (<?php echo e($compte['email']); ?>).</p>
        <?php else: ?>
            <p>Entrez l'e-mail utilisé lors de la commande, ou <a href="<?php echo e(terraqUrlConnexion()); ?>">connectez-vous</a> pour les voir directement.</p>
        <?php endif; ?>
    </div>

    <?php if (!$compte): ?> <!-- le formulaire de recherche ne sert qu'au visiteur non connecté -->
        <form class="lookup marge-bas fade-in delai-1" method="get" action="ecommerce.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <label for="email" class="sr-only">E-mail</label> <!-- étiquette du champ -->
            <input type="email" id="email" name="email" placeholder="vous@exemple.tn" value="<?php echo e($email); ?>" required> <!-- champ de saisie (email) -->
            <button type="submit" class="btn btn-primary"><?php echo icon('search', 18); ?> Rechercher</button> <!-- bouton d'envoi -->
        </form> <!-- fin de form -->
        <?php if ($erreur): ?><p class="field-error"><?php echo e($erreur); ?></p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    <?php endif; ?>

    <?php if ($email && !$commandes): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="empty fade-in"> <!-- bloc « empty » -->
            <span class="ic"><?php echo icon('package', 34); ?></span> <!-- élément « ic » -->
            <h3><?php echo $compte ? "Vous n'avez pas encore de commande" : 'Aucune commande pour cet e-mail'; ?></h3> <!-- sous-titre -->
            <p>Vérifiez l'adresse ou passez votre première commande.</p> <!-- paragraphe -->
            <a href="boutique.php" class="btn btn-primary">Découvrir les offres</a> <!-- lien en forme de bouton -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->

    <?php foreach ($commandes as $i => $c):
        $lignes = $ecommerceC->lignesCommande($c['idCommande']);  // on demande au contrôleur : lignesCommande()
        $position = array_search($c['statutCommande'], $etapes);
        $annulee = $c['statutCommande'] === 'Annulée';
    ?>
        <article class="order-card reveal delai-<?php echo $i % 3; ?>"> <!-- carte -->
            <div class="order-head"> <!-- bloc « order-head » -->
                <div>
                    <h3><?php echo e($c['reference']); ?> <?php echo badgeStatut($c['statutCommande']); ?></h3> <!-- sous-titre -->
                    <span class="order-meta"> <!-- élément « order-meta » -->
                        Passée le <?php echo date('d/m/Y à H:i', strtotime($c['dateCommande'])); ?> ·
                        <?php echo (int) $c['nbArticles']; ?> article(s) · <?php echo e($c['modePaiement']); ?> <!-- valeur affichée par PHP -->
                    </span>
                </div>
                <strong class="price"><?php echo prix($c['total']); ?></strong> <!-- texte en gras -->
            </div>

            <?php if (!$annulee): ?> <!-- affiché seulement si la condition est vraie -->
                <div class="timeline" aria-label="Suivi : <?php echo e($c['statutCommande']); ?>"> <!-- bloc « timeline » -->
                    <span class="bar largeur-<?php echo $position * 25; ?>"></span> <!-- élément « bar » -->
                    <?php foreach ($etapes as $k => $etape): ?> <!-- boucle : un passage par élément de $etapes -->
                        <div class="tl-step <?php echo $k <= $position ? 'done' : ''; ?>"> <!-- bloc « tl-step » -->
                            <span class="dot"><?php echo $k <= $position ? icon('check', 14) : ''; ?></span> <!-- élément « dot » -->
                            <span><?php echo $etape; ?></span>
                        </div>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </div>
            <?php endif; ?> <!-- fin de la condition -->

            <details class="order-lines">
                <summary>Voir le détail</summary>
                <?php foreach ($lignes as $l): ?> <!-- boucle : un passage par élément de $lignes -->
                    <div class="mini-line"> <!-- bloc « mini-line » -->
                        <img src="<?php echo IMG_URL . e($l['image']); ?>" alt="" width="52" height="52"> <!-- image (alt = texte pour l'accessibilité) -->
                        <div><?php echo e($l['nom']); ?> <?php echo badgeStatut($l['statutVente']); ?><br><small><?php echo $l['quantite']; ?> × <?php echo prix($l['prixUnitaire']); ?> · <?php echo e($l['ferme']); ?></small></div>
                        <strong><?php echo prix($l['montant']); ?></strong> <!-- texte en gras -->
                    </div>
                <?php endforeach; ?> <!-- fin de la boucle -->
                <p class="order-meta marge-haut-petite"><?php echo icon('pin', 14); ?> <?php echo e($c['adresseLivraison'] . ', ' . $c['ville']); ?> · Livraison : <?php echo $c['fraisLivraison'] > 0 ? prix($c['fraisLivraison']) : 'gratuite'; ?></p> <!-- paragraphe -->
            </details>

            <div class="order-actions">
                <?php if ($c['statutCommande'] === 'En attente'): ?> <!-- UPDATE côté client -->
                    <a href="modifier-commande.php?ref=<?php echo urlencode($c['reference']); ?>" class="btn btn-ghost btn-sm"><?php echo icon('pin', 16); ?> Modifier la livraison</a>
                <?php endif; ?>
                <!-- remet les mêmes produits dans le panier -->
                <form method="post" action="panier.php">
                    <?php echo AuthBoutiqueController::champCsrf(); ?>
                    <input type="hidden" name="action" value="recommander">
                    <input type="hidden" name="reference" value="<?php echo e($c['reference']); ?>">
                    <button type="submit" class="btn btn-ghost btn-sm"><?php echo icon('cart', 16); ?> Commander à nouveau</button>
                </form>
                <?php if ($c['statutCommande'] === 'En attente' || $c['statutCommande'] === 'Confirmée'): ?> <!-- règle : pas encore expédiée -->
                    <form method="post" action="ecommerce.php" data-confirm="Annuler la commande <?php echo e($c['reference']); ?> ?">
                        <?php echo AuthBoutiqueController::champCsrf(); ?>
                        <input type="hidden" name="action" value="annuler">
                        <input type="hidden" name="reference" value="<?php echo e($c['reference']); ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><?php echo icon('x', 16); ?> Annuler la commande</button>
                    </form>
                <?php endif; ?>
            </div>
        </article> <!-- fin de article -->
    <?php endforeach; ?> <!-- fin de la boucle -->

    <?php if (!$email): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="alert alert-info fade-in delai-2"> <!-- bloc « alert » -->
            <?php echo icon('mail', 18); ?> <!-- valeur affichée par PHP -->
            <span>Astuce démo : essayez avec <strong>karim@mail.tn</strong> ou <strong>ines@mail.tn</strong>.</span>
        </div>
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
