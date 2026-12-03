<?php
require_once __DIR__ . '/../../config.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../controllers/ECommerceController.php';  // on charge le contrôleur ECommerceController
require_once __DIR__ . '/../controllers/AuthController.php';          // jeton CSRF
require_once __DIR__ . '/../controllers/VendeurController.php';  // on charge le contrôleur VendeurController

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController
$panier = $ecommerceC->contenuPanier();  // on demande au contrôleur : contenuPanier()

if (empty($panier['lignes'])) {
    rediriger('panier.php');  // redirection vers une autre page
}

$donnees = [
    'nomClient' => '', 'emailClient' => $_SESSION['emailClient'] ?? '', 'telephoneClient' => '',
    'adresseLivraison' => '', 'ville' => '', 'modePaiement' => 'Paiement à la livraison'
];
$erreurs = [];  // pas d'erreur au départ
$erreurGenerale = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
    if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {   // contrôle CSRF
        flash('Session expirée, réessayez.', 'error');  // message affiché une seule fois sur la page suivante
        rediriger('commande.php');  // redirection vers une autre page
    }
    foreach ($donnees as $champ => $v) {  // on parcourt chaque élément de $donnees
        $donnees[$champ] = trim($_POST[$champ] ?? '');
    }
    $erreurs = $ecommerceC->validerFormulaire($donnees);  // on demande au contrôleur : validerFormulaire()

    if (empty($erreurs)) {  // aucune erreur : on peut enregistrer
        $commande = new ECommerce(
            $donnees['nomClient'], $donnees['emailClient'], $donnees['telephoneClient'],
            $donnees['adresseLivraison'], $donnees['ville'], $donnees['modePaiement'],
            $panier['sousTotal'], $panier['frais']
        );
        [$ok, $resultat] = $ecommerceC->passerCommande($commande);
        if ($ok) {
            rediriger('confirmation.php?ref=' . urlencode($resultat));  // redirection vers une autre page
        }
        $erreurGenerale = $resultat;
        $panier = $ecommerceC->contenuPanier();  // on demande au contrôleur : contenuPanier()
    }
}

// affiche l'erreur sous un champ
function erreur($champ, $erreurs)
{
    if (isset($erreurs[$champ])) {
        return '<p class="field-error" id="err-' . $champ . '">' . icon('x', 14) . e($erreurs[$champ]) . '</p>';
    }
    return '';
}

$pageTitle = "Commande";  // titre de l'onglet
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
        <nav class="breadcrumb" aria-label="Étapes"><a href="panier.php">Panier</a> / <span>Livraison &amp; paiement</span></nav> <!-- navigation -->
        <h1>Finaliser ma commande</h1> <!-- titre principal -->
    </div>

    <form method="post" action="commande.php" class="cart-layout" novalidate data-loading data-validate> <!-- data-validate : contrôle JS (validation.js) + contrôle PHP --> <!-- formulaire envoyé en POST -->
        <?php echo AuthController::champCsrf(); ?> <!-- jeton CSRF caché -->
        <div class="card fade-in"> <!-- bloc « card » -->
            <?php if ($erreurGenerale): ?> <!-- affiché seulement si la condition est vraie -->
                <div class="alert alert-error" role="alert"><?php echo icon('x', 18); ?> <?php echo e($erreurGenerale); ?></div> <!-- bloc « alert » -->
            <?php elseif ($erreurs): ?> <!-- sinon, si... -->
                <div class="alert alert-error" role="alert"><?php echo icon('x', 18); ?> Merci de corriger les champs indiqués.</div> <!-- bloc « alert » -->
            <?php endif; ?> <!-- fin de la condition -->

            <h3 style="margin-bottom:18px"><?php echo icon('user', 20); ?> Vos coordonnées</h3> <!-- sous-titre -->

            <div class="form-group <?php echo isset($erreurs['nomClient']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="nomClient">Nom complet</label> <!-- étiquette du champ -->
                <input type="text" id="nomClient" name="nomClient" value="<?php echo e($donnees['nomClient']); ?>" autocomplete="name" placeholder="Ex : Mariem Jlassi" data-rules="required|min:3|lettres"> <!-- champ de saisie (text) -->
                <?php echo erreur('nomClient', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>

            <div class="form-row"> <!-- bloc « form-row » -->
                <div class="form-group <?php echo isset($erreurs['emailClient']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                    <label for="emailClient">E-mail</label> <!-- étiquette du champ -->
                    <input type="email" id="emailClient" name="emailClient" value="<?php echo e($donnees['emailClient']); ?>" autocomplete="email" placeholder="vous@exemple.tn" data-rules="required|email"> <!-- champ de saisie (email) -->
                    <?php echo erreur('emailClient', $erreurs) ?: '<p class="helper">Pour suivre votre commande.</p>'; ?> <!-- valeur affichée par PHP -->
                </div>
                <div class="form-group <?php echo isset($erreurs['telephoneClient']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                    <label for="telephoneClient">Téléphone</label> <!-- étiquette du champ -->
                    <input type="tel" id="telephoneClient" name="telephoneClient" value="<?php echo e($donnees['telephoneClient']); ?>" autocomplete="tel" placeholder="20 123 456" inputmode="numeric" data-rules="required|phone"> <!-- champ de saisie (tel) -->
                    <?php echo erreur('telephoneClient', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>
            </div>

            <h3 style="margin:10px 0 18px"><?php echo icon('truck', 20); ?> Livraison</h3> <!-- sous-titre -->

            <div class="form-row"> <!-- bloc « form-row » -->
                <div class="form-group <?php echo isset($erreurs['adresseLivraison']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                    <label for="adresseLivraison">Adresse</label> <!-- étiquette du champ -->
                    <input type="text" id="adresseLivraison" name="adresseLivraison" value="<?php echo e($donnees['adresseLivraison']); ?>" autocomplete="street-address" placeholder="N°, rue, quartier" data-rules="required|min:5"> <!-- champ de saisie (text) -->
                    <?php echo erreur('adresseLivraison', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>
                <div class="form-group <?php echo isset($erreurs['ville']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                    <label for="ville">Ville</label> <!-- étiquette du champ -->
                    <select id="ville" name="ville" data-rules="required"> <!-- liste déroulante -->
                        <option value="">-- Choisir --</option> <!-- choix de la liste -->
                        <?php foreach (VendeurController::villes() as $v): ?>
                            <option <?php echo $donnees['ville'] === $v ? 'selected' : ''; ?>><?php echo $v; ?></option> <!-- choix de la liste -->
                        <?php endforeach; ?> <!-- fin de la boucle -->
                    </select>
                    <?php echo erreur('ville', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>
            </div>

            <h3 style="margin:10px 0 18px"><?php echo icon('receipt', 20); ?> Paiement</h3> <!-- sous-titre -->
            <div class="pay-options"> <!-- bloc « pay-options » -->
                <?php
                $descriptions = [
                    'Paiement à la livraison' => 'Payez en espèces à la réception.',
                    'Virement bancaire' => 'Le RIB vous est envoyé par e-mail.',
                    'D17 / e-Dinar' => 'Paiement mobile via l\'application D17.'
                ];
                foreach (ECommerceController::modesPaiement() as $mode): ?>
                    <label class="pay-option"> <!-- étiquette du champ -->
                        <input type="radio" name="modePaiement" value="<?php echo e($mode); ?>" <?php echo $donnees['modePaiement'] === $mode ? 'checked' : ''; ?>> <!-- champ de saisie (radio) -->
                        <span><?php echo e($mode); ?><small><?php echo $descriptions[$mode]; ?></small></span>
                    </label>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </div>
            <?php echo erreur('modePaiement', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <aside class="card summary fade-in" style="--i:1"> <!-- colonne latérale -->
            <h3>Votre commande</h3> <!-- sous-titre -->
            <?php foreach ($panier['lignes'] as $l): ?> <!-- boucle : un passage par élément de $panier['lignes'] -->
                <div class="mini-line"> <!-- bloc « mini-line » -->
                    <img src="<?php echo IMG_URL . e($l['image']); ?>" alt="" width="52" height="52"> <!-- image (alt = texte pour l'accessibilité) -->
                    <div><?php echo e($l['nom']); ?><br><small><?php echo $l['quantite']; ?> × <?php echo prix($l['prix']); ?></small></div>
                    <strong><?php echo prix($l['totalLigne']); ?></strong> <!-- texte en gras -->
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
            <div class="summary-line" style="margin-top:10px"><span>Sous-total</span><strong><?php echo prix($panier['sousTotal']); ?></strong></div> <!-- bloc « summary-line » -->
            <div class="summary-line"><span>Livraison</span><strong><?php echo $panier['frais'] ? prix($panier['frais']) : 'Gratuite'; ?></strong></div> <!-- bloc « summary-line » -->
            <div class="summary-line summary-total"><span>Total</span><strong><?php echo prix($panier['total']); ?></strong></div> <!-- bloc « summary-line » -->
            <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px"><?php echo icon('check', 18); ?> Confirmer la commande</button> <!-- bouton d'envoi -->
            <a href="panier.php" class="btn btn-ghost btn-block" style="margin-top:10px">Modifier le panier</a> <!-- lien en forme de bouton -->
        </aside> <!-- fin de aside -->
    </form> <!-- fin de form -->

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
