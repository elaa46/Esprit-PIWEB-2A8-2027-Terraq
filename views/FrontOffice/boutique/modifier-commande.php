<?php
// =========================================================
// modifier-commande.php : le client modifie sa commande (UPDATE côté FrontOffice)
// Règle métier : possible seulement tant que la commande est « En attente »
// =========================================================
require_once __DIR__ . '/../../../config/boutique.php';                           // session sécurisée + fonctions utiles
require_once __DIR__ . '/includes/icons.php';                         // icônes + badgeStatut()
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ECommerceController.php';     // contrôleur des commandes
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // jeton CSRF
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/VendeurController.php';       // liste des villes

$ecommerceC = new ECommerceController();                              // nouvel objet ECommerceController
$reference = trim($_GET['ref'] ?? '');                                // référence lue dans l'adresse (?ref=TQ-1002)
$compte = terraqCompte();                                             // compte TERRAQ connecté (ou null)
$email = $_SESSION['emailClient'] ?? '';                               // visiteur : e-mail de sa recherche
if ($compte) {
    $email = $compte['email'];                                        // connecté : e-mail du compte
}

$commande = $ecommerceC->commandeModifiableParClient($reference, $email); // sa commande, et encore « En attente » ?
if (!$commande) {
    flash("Cette commande ne peut plus être modifiée (déjà confirmée, ou ce n'est pas la vôtre).", 'error');
    rediriger('ecommerce.php');                                       // retour au suivi des commandes
}

// valeurs du formulaire : au départ, celles de la commande
$donnees = [
    'nomClient' => $commande['nomClient'], 'telephoneClient' => $commande['telephoneClient'],
    'adresseLivraison' => $commande['adresseLivraison'], 'ville' => $commande['ville'],
    'modePaiement' => $commande['modePaiement']
];
$erreurs = [];                                                        // pas d'erreur au départ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {                          // le formulaire a été envoyé
    if (!AuthBoutiqueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) { // contrôle CSRF
        flash('Session expirée, réessayez.', 'error');
        rediriger('modifier-commande.php?ref=' . urlencode($reference));
    }
    foreach ($donnees as $champ => $v) {                              // on relit chaque champ envoyé
        $donnees[$champ] = trim($_POST[$champ] ?? '');
    }
    $erreurs = $ecommerceC->modifierParClient($reference, $email, $donnees); // tableau vide = c'est enregistré
    if (empty($erreurs)) {
        flash("Commande " . $reference . " modifiée.");               // message affiché sur la page suivante
        rediriger('ecommerce.php');
    }
}

// affiche l'erreur PHP sous un champ
function erreurChampClient($champ, $erreurs)
{
    if (!isset($erreurs[$champ])) {
        return '';
    }
    return '<p class="field-error">' . icon('x', 14) . e($erreurs[$champ]) . '</p>';
}

$pageTitle = "Modifier ma commande";                                  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <div class="page-head fade-in"> <!-- titre de la page -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="ecommerce.php">Mes commandes</a> / <span><?php echo e($reference); ?></span></nav>
        <h1>Modifier ma commande <?php echo badgeStatut($commande['statutCommande']); ?></h1>
        <p>Vous pouvez changer la livraison et le paiement tant que la commande n'est pas confirmée.</p>
    </div>

    <form method="post" action="modifier-commande.php?ref=<?php echo urlencode($reference); ?>" class="card fade-in" novalidate data-validate> <!-- data-validate : contrôle JS (validation.js) -->
        <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->

        <?php if (isset($erreurs['general'])): ?> <!-- erreur de règle métier -->
            <div class="alert alert-error" role="alert"><?php echo icon('x', 18); ?> <?php echo e($erreurs['general']); ?></div>
        <?php elseif ($erreurs): ?> <!-- erreurs de champs -->
            <div class="alert alert-error" role="alert"><?php echo icon('x', 18); ?> Merci de corriger les champs indiqués.</div>
        <?php endif; ?>

        <div class="form-row"> <!-- deux champs côte à côte -->
            <div class="form-group <?php echo isset($erreurs['nomClient']) ? 'has-error' : ''; ?>">
                <label for="nomClient">Nom complet</label>
                <input type="text" id="nomClient" name="nomClient" value="<?php echo e($donnees['nomClient']); ?>" data-rules="required|min:3|lettres">
                <?php echo erreurChampClient('nomClient', $erreurs); ?>
            </div>
            <div class="form-group <?php echo isset($erreurs['telephoneClient']) ? 'has-error' : ''; ?>">
                <label for="telephoneClient">Téléphone</label>
                <input type="tel" id="telephoneClient" name="telephoneClient" value="<?php echo e($donnees['telephoneClient']); ?>" inputmode="numeric" data-rules="required|phone">
                <?php echo erreurChampClient('telephoneClient', $erreurs); ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group <?php echo isset($erreurs['adresseLivraison']) ? 'has-error' : ''; ?>">
                <label for="adresseLivraison">Adresse</label>
                <input type="text" id="adresseLivraison" name="adresseLivraison" value="<?php echo e($donnees['adresseLivraison']); ?>" data-rules="required|min:5">
                <?php echo erreurChampClient('adresseLivraison', $erreurs); ?>
            </div>
            <div class="form-group <?php echo isset($erreurs['ville']) ? 'has-error' : ''; ?>">
                <label for="ville">Ville</label>
                <select id="ville" name="ville" data-rules="required">
                    <option value="">-- Choisir --</option>
                    <?php foreach (VendeurController::villes() as $v): ?>
                        <option <?php echo $donnees['ville'] === $v ? 'selected' : ''; ?>><?php echo e($v); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php echo erreurChampClient('ville', $erreurs); ?>
            </div>
        </div>

        <div class="form-group <?php echo isset($erreurs['modePaiement']) ? 'has-error' : ''; ?>">
            <label for="modePaiement">Mode de paiement</label>
            <select id="modePaiement" name="modePaiement" data-rules="required">
                <?php foreach (ECommerceController::modesPaiement() as $mode): ?>
                    <?php if ($mode === 'Carte bancaire' && $commande['modePaiement'] !== 'Carte bancaire') continue; ?> <!-- la carte se saisit seulement au moment de la commande -->
                    <option <?php echo $donnees['modePaiement'] === $mode ? 'selected' : ''; ?>><?php echo e($mode); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo erreurChampClient('modePaiement', $erreurs); ?>
        </div>

        <p class="helper"><?php echo icon('mail', 14); ?> E-mail de la commande : <strong><?php echo e($commande['emailClient']); ?></strong> (non modifiable) · Total : <strong><?php echo prix($commande['total']); ?></strong></p>

        <div class="form-actions"> <!-- boutons -->
            <button type="submit" class="btn btn-primary"><?php echo icon('check', 18); ?> Enregistrer</button>
            <a href="ecommerce.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->
<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
