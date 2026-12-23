<?php
// =========================================================
// commande.php : « Finaliser ma commande » (étape 2 sur 3 : Panier → Livraison & paiement → Confirmation)
// - les coordonnées sont PRÉ-REMPLIES depuis le compte TERRAQ connecté (plus besoin de les retaper)
// - 4 modes de paiement, chacun avec ses propres champs : carte, D17, virement, à la livraison
// - contrôle de saisie en JS (validation.js) ET en PHP (ECommerceController) ; carte et RIB jamais enregistrés
// =========================================================
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ECommerceController.php';  // on charge le contrôleur ECommerceController
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // jeton CSRF
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/VendeurController.php';  // on charge le contrôleur VendeurController

$ecommerceC = new ECommerceController();  // nouvel objet ECommerceController
$panier = $ecommerceC->contenuPanier();  // on demande au contrôleur : contenuPanier()

if (empty($panier['lignes'])) {
    rediriger('panier.php');  // panier vide : rien à finaliser
}

// Valeurs de départ : le compte connecté remplit ce qu'il connaît
$donnees = $ecommerceC->coordonneesDuCompte();                        // nom, e-mail, téléphone, adresse, ville ('' si inconnu)
$donnees['modePaiement'] = 'Carte bancaire';
$adresseConnue = $donnees['adresseLivraison'] !== '';                 // reprise de la dernière commande ?
$emailCompte = $donnees['emailClient'];                               // '' pour un visiteur
$connecte = $emailCompte !== '';
if (!$connecte) {
    $donnees['emailClient'] = $_SESSION['emailClient'] ?? '';         // visiteur : l'e-mail de sa dernière recherche
}
$coordonneesCompletes = $connecte && $donnees['telephoneClient'] !== ''; // si oui, le bloc « coordonnées » est replié

// Champs du paiement : jamais pré-remplis avec le numéro de carte, le CVV ou le RIB (sécurité)
$paiement = [
    'carteTitulaire' => $donnees['nomClient'],
    'carteExpiration' => '',
    'virementTitulaire' => $donnees['nomClient'],
    'd17Numero' => $donnees['telephoneClient']
];
$erreurs = [];                                                        // [champ => message]
$erreurGenerale = '';                                                 // ex : stock insuffisant

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!AuthBoutiqueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flash('Session expirée, réessayez.', 'error');
        rediriger('commande.php');
    }

    // 1. on lit les champs du formulaire
    foreach ($donnees as $champ => $valeur) {
        $donnees[$champ] = trim($_POST[$champ] ?? '');
    }
    if ($connecte) {
        $donnees['emailClient'] = $emailCompte;                       // l'e-mail du compte ne se change pas ici
    }
    foreach ($paiement as $champ => $valeur) {
        $paiement[$champ] = trim($_POST[$champ] ?? '');
    }

    // 2. on contrôle les coordonnées, puis le paiement
    $erreurs = $ecommerceC->validerFormulaire($donnees);
    if (isset($erreurs['nomClient']) || isset($erreurs['telephoneClient'])) {
        $coordonneesCompletes = false;                                // une erreur dans ce bloc : on l'ouvre
    }
    $controle = $ecommerceC->validerPaiement($donnees['modePaiement'], $_POST);
    foreach ($controle['erreurs'] as $champ => $message) {
        $erreurs[$champ] = $message;
    }

    // 3. tout est bon : on enregistre la commande
    if (empty($erreurs)) {
        $commande = new ECommerce(
            $donnees['nomClient'], $donnees['emailClient'], $donnees['telephoneClient'],
            $donnees['adresseLivraison'], $donnees['ville'], $donnees['modePaiement'],
            $panier['sousTotal'], $panier['frais']
        );
        $resultat = $ecommerceC->passerCommande($commande);
        if ($resultat['ok']) {
            $reference = $resultat['reference'];
            $_SESSION['paiementResume'][$reference] = $controle['resume']; // ex : Visa •••• 4242
            rediriger('confirmation.php?ref=' . $reference);
        }
        $erreurGenerale = $resultat['message'];
        $panier = $ecommerceC->contenuPanier();                       // le stock a peut-être changé
    }
}

// Affiche l'erreur sous un champ ; s'il n'y en a pas, affiche le texte d'aide (facultatif)
function erreur($champ, $erreurs, $aide = '')
{
    if (isset($erreurs[$champ])) {
        return '<p class="field-error" id="err-' . $champ . '">' . icon('x', 14) . e($erreurs[$champ]) . '</p>';
    }
    if ($aide !== '') {
        return '<p class="helper">' . $aide . '</p>';
    }
    return '';
}

// Textes d'aide qui dépendent du client
$aideEmail = 'Pour suivre votre commande.';
if ($connecte) {
    $aideEmail = 'E-mail de votre compte : vos commandes y sont rattachées.';
}
$aideAdresse = '';
if ($adresseConnue) {
    $aideAdresse = 'Reprise de votre dernière commande.';
}

// Texte et icône de chaque mode de paiement (affichés dans les tuiles)
$modes = [
    'Carte bancaire'          => ['icone' => 'card',  'texte' => 'Visa, Mastercard'],
    'D17 / e-Dinar'           => ['icone' => 'phone', 'texte' => 'Application D17'],
    'Virement bancaire'       => ['icone' => 'bank',  'texte' => 'Depuis votre banque'],
    'Paiement à la livraison' => ['icone' => 'cash',  'texte' => 'En espèces'],
];
$mode = $donnees['modePaiement'];                                      // mode sélectionné
$texteBouton = 'Confirmer la commande';
if ($mode === 'Carte bancaire' || $mode === 'D17 / e-Dinar') {        // paiement immédiat
    $texteBouton = 'Payer ' . prix($panier['total']);
}
$pageTitle = "Finaliser ma commande";  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container checkout"> <!-- contenu principal de la page -->

    <div class="page-head"> <!-- titre + étapes -->
        <ol class="steps" aria-label="Étapes de la commande"> <!-- où en est le client -->
            <li class="done"><a href="panier.php"><span><?php echo icon('check', 14); ?></span> Panier</a></li>
            <li class="current" aria-current="step"><span>2</span> Livraison &amp; paiement</li>
            <li><span>3</span> Confirmation</li>
        </ol>
        <h1>Finaliser ma commande</h1> <!-- titre principal -->
    </div>

    <form method="post" action="commande.php" class="cart-layout" novalidate data-loading data-validate> <!-- data-validate : contrôle JS (validation.js) + contrôle PHP -->
        <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->
        <div class="checkout-main"> <!-- colonne de gauche : 3 blocs -->

            <?php if ($erreurGenerale): ?>
                <div class="alert alert-error" role="alert"><?php echo icon('x', 18); ?> <?php echo e($erreurGenerale); ?></div>
            <?php elseif ($erreurs): ?>
                <div class="alert alert-error" role="alert"><?php echo icon('x', 18); ?> Merci de corriger les champs indiqués.</div>
            <?php endif; ?>

            <!-- ===== 1. Coordonnées ===== -->
            <section class="card checkout-block" aria-labelledby="titre-coord">
                <h2 id="titre-coord"><span class="block-num">1</span> Vos coordonnées</h2>

                <?php if ($connecte): ?> <!-- compte TERRAQ connecté : on le dit au client -->
                    <p class="from-account"><?php echo icon('user', 16); ?> Remplies depuis votre compte TERRAQ. Vérifiez-les, c'est tout.</p>
                <?php else: ?>
                    <p class="from-account muted"><?php echo icon('user', 16); ?> <span><a href="<?php echo e(terraqUrlConnexion()); ?>">Connectez-vous</a> pour ne pas avoir à remplir ces champs.</span></p>
                <?php endif; ?>

                <details class="coord-details" <?php echo $coordonneesCompletes ? '' : 'open'; ?>> <!-- fermé = résumé, ouvert = champs modifiables -->
                    <summary> <!-- résumé cliquable -->
                        <span class="coord-recap">
                            <strong><?php echo e($donnees['nomClient']); ?></strong>
                            <span><?php echo e($donnees['emailClient']); ?> · <?php echo e($donnees['telephoneClient']); ?></span>
                        </span>
                        <span class="coord-edit"><?php echo icon('edit', 16); ?> Modifier</span>
                    </summary>

                    <div class="form-group <?php echo isset($erreurs['nomClient']) ? 'has-error' : ''; ?>">
                        <label for="nomClient">Nom complet</label>
                        <input type="text" id="nomClient" name="nomClient" value="<?php echo e($donnees['nomClient']); ?>" autocomplete="name" placeholder="Ex : Mariem Jlassi" data-rules="required|min:3|lettres">
                        <?php echo erreur('nomClient', $erreurs); ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group <?php echo isset($erreurs['emailClient']) ? 'has-error' : ''; ?>">
                            <label for="emailClient">E-mail</label>
                            <input type="email" id="emailClient" name="emailClient" value="<?php echo e($donnees['emailClient']); ?>" autocomplete="email" placeholder="vous@exemple.tn" data-rules="required|email" <?php echo $connecte ? 'readonly' : ''; ?>> <!-- connecté : e-mail du compte, non modifiable -->
                            <?php echo erreur('emailClient', $erreurs, $aideEmail); ?>
                        </div>
                        <div class="form-group <?php echo isset($erreurs['telephoneClient']) ? 'has-error' : ''; ?>">
                            <label for="telephoneClient">Téléphone</label>
                            <input type="tel" id="telephoneClient" name="telephoneClient" value="<?php echo e($donnees['telephoneClient']); ?>" autocomplete="tel" placeholder="20 123 456" inputmode="numeric" data-rules="required|phone">
                            <?php echo erreur('telephoneClient', $erreurs, 'Le livreur vous appelle avant de passer.'); ?>
                        </div>
                    </div>
                </details>
            </section>

            <!-- ===== 2. Livraison ===== -->
            <section class="card checkout-block" aria-labelledby="titre-livraison">
                <h2 id="titre-livraison"><span class="block-num">2</span> Adresse de livraison</h2>
                <div class="form-row">
                    <div class="form-group <?php echo isset($erreurs['adresseLivraison']) ? 'has-error' : ''; ?>">
                        <label for="adresseLivraison">Adresse</label>
                        <input type="text" id="adresseLivraison" name="adresseLivraison" value="<?php echo e($donnees['adresseLivraison']); ?>" autocomplete="street-address" placeholder="N°, rue, quartier" data-rules="required|min:5">
                        <?php echo erreur('adresseLivraison', $erreurs, $aideAdresse); ?>
                    </div>
                    <div class="form-group <?php echo isset($erreurs['ville']) ? 'has-error' : ''; ?>">
                        <label for="ville">Ville</label>
                        <select id="ville" name="ville" data-rules="required" autocomplete="address-level2">
                            <option value="">-- Choisir --</option>
                            <?php foreach (VendeurController::villes() as $v): ?>
                                <option <?php echo $donnees['ville'] === $v ? 'selected' : ''; ?>><?php echo e($v); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php echo erreur('ville', $erreurs); ?>
                    </div>
                </div>
                <p class="delivery-note"><?php echo icon('truck', 18); ?> Livraison en 24 à 72 h par les fermes · <?php echo $panier['frais'] ? prix($panier['frais']) . ' (gratuite dès ' . prix(SEUIL_LIVRAISON_GRATUITE) . ')' : '<strong>offerte</strong> pour cette commande'; ?></p>
            </section>

            <!-- ===== 3. Paiement ===== -->
            <section class="card checkout-block" aria-labelledby="titre-paiement">
                <h2 id="titre-paiement"><span class="block-num">3</span> Paiement</h2>

                <div class="pay-tiles" role="radiogroup" aria-labelledby="titre-paiement"> <!-- 4 tuiles = 4 boutons radio -->
                    <?php foreach (ECommerceController::modesPaiement() as $m): ?>
                        <label class="pay-tile">
                            <input type="radio" name="modePaiement" value="<?php echo e($m); ?>" <?php echo $mode === $m ? 'checked' : ''; ?> data-pay-mode>
                            <span class="pay-tile-ic"><?php echo icon($modes[$m]['icone'], 22); ?></span>
                            <span class="pay-tile-txt"><strong><?php echo e($m === 'Paiement à la livraison' ? 'À la livraison' : $m); ?></strong><small><?php echo e($modes[$m]['texte']); ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php echo erreur('modePaiement', $erreurs); ?>

                <!-- Chaque mode a son panneau. Le panneau non choisi est désactivé (disabled) :
                     ses champs ne sont ni contrôlés ni envoyés. paiement.js change de panneau au clic. -->

                <!-- Carte bancaire -->
                <fieldset class="pay-panel" data-pay-panel="Carte bancaire" <?php echo $mode === 'Carte bancaire' ? '' : 'disabled hidden'; ?>>
                    <legend class="sr-only">Carte bancaire</legend>
                    <div class="card-zone">
                        <div class="card-visual" aria-hidden="true"> <!-- aperçu de la carte, mis à jour pendant la saisie -->
                            <div class="cv-top"><span class="cv-chip"></span><span class="cv-brand" data-cv-brand>Carte</span></div>
                            <div class="cv-number" data-cv-number>•••• •••• •••• ••••</div>
                            <div class="cv-bottom">
                                <span><small>Titulaire</small><b data-cv-name>VOTRE NOM</b></span>
                                <span><small>Expire</small><b data-cv-exp>MM/AA</b></span>
                            </div>
                        </div>
                        <div class="card-fields">
                            <div class="form-group <?php echo isset($erreurs['carteNumero']) ? 'has-error' : ''; ?>">
                                <label for="carteNumero">Numéro de carte</label>
                                <input type="text" id="carteNumero" name="carteNumero" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="1234 5678 9012 3456" data-rules="required|carte" data-card-number>
                                <?php echo erreur('carteNumero', $erreurs); ?>
                            </div>
                            <div class="form-group <?php echo isset($erreurs['carteTitulaire']) ? 'has-error' : ''; ?>">
                                <label for="carteTitulaire">Nom sur la carte</label>
                                <input type="text" id="carteTitulaire" name="carteTitulaire" value="<?php echo e($paiement['carteTitulaire']); ?>" autocomplete="cc-name" placeholder="Ex : Mariem Jlassi" data-rules="required|min:3|lettres" data-card-name>
                                <?php echo erreur('carteTitulaire', $erreurs); ?>
                            </div>
                            <div class="form-row form-row-tight">
                                <div class="form-group <?php echo isset($erreurs['carteExpiration']) ? 'has-error' : ''; ?>">
                                    <label for="carteExpiration">Expiration</label>
                                    <input type="text" id="carteExpiration" name="carteExpiration" value="<?php echo e($paiement['carteExpiration']); ?>" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="MM/AA" data-rules="required|expiration" data-card-exp>
                                    <?php echo erreur('carteExpiration', $erreurs); ?>
                                </div>
                                <div class="form-group <?php echo isset($erreurs['carteCvv']) ? 'has-error' : ''; ?>">
                                    <label for="carteCvv">Code CVV</label>
                                    <input type="password" id="carteCvv" name="carteCvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="123" data-rules="required|cvv">
                                    <?php echo erreur('carteCvv', $erreurs, '3 chiffres au dos.'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="test-cards"> <!-- exemples de cartes : un clic remplit le formulaire -->
                        <p><strong>Cartes de test</strong> · paiement simulé, aucun débit réel. Date : une date future (ex : 12/29), CVV : 123.</p>
                        <div class="test-cards-list">
                            <?php foreach (ECommerceController::cartesDeTest() as $t): ?>
                                <button type="button" class="test-card <?php echo $t['resultat'] === 'Acceptée' ? '' : 'is-refused'; ?>" data-test-card="<?php echo e($t['numero']); ?>">
                                    <span><?php echo e($t['marque']); ?> · <?php echo e($t['numero']); ?></span>
                                    <small><?php echo e($t['resultat']); ?></small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </fieldset>

                <!-- D17 / e-Dinar -->
                <fieldset class="pay-panel" data-pay-panel="D17 / e-Dinar" <?php echo $mode === 'D17 / e-Dinar' ? '' : 'disabled hidden'; ?>>
                    <legend class="sr-only">D17 / e-Dinar</legend>
                    <div class="form-group <?php echo isset($erreurs['d17Numero']) ? 'has-error' : ''; ?>">
                        <label for="d17Numero">Numéro de téléphone lié à D17</label>
                        <input type="tel" id="d17Numero" name="d17Numero" value="<?php echo e($paiement['d17Numero']); ?>" inputmode="numeric" placeholder="Ex : 20 123 456" data-rules="required|d17">
                        <?php echo erreur('d17Numero', $erreurs); ?>
                    </div>
                    <ol class="pay-howto">
                        <li>Vous confirmez la commande.</li>
                        <li>Une demande de <strong><?php echo prix($panier['total']); ?></strong> arrive dans l'application D17.</li>
                        <li>Vous la validez avec votre code D17 : la ferme prépare votre colis.</li>
                    </ol>
                </fieldset>

                <!-- Virement bancaire -->
                <fieldset class="pay-panel" data-pay-panel="Virement bancaire" <?php echo $mode === 'Virement bancaire' ? '' : 'disabled hidden'; ?>>
                    <legend class="sr-only">Virement bancaire</legend>
                    <div class="rib-box">
                        <div>
                            <small>Virez <?php echo prix($panier['total']); ?> sur le RIB de la boutique (exemple de démonstration)</small>
                            <strong class="rib-value" id="ribBoutique"><?php echo e(ECommerceController::RIB_BOUTIQUE); ?></strong>
                            <small>Bénéficiaire : TERRAQ Boutique · Motif : la référence de commande (donnée à l'étape suivante)</small>
                        </div>
                        <button type="button" class="btn btn-ghost btn-sm" data-copy="#ribBoutique"><?php echo icon('copy', 16); ?> <span>Copier</span></button>
                    </div>
                    <div class="form-row">
                        <div class="form-group <?php echo isset($erreurs['virementTitulaire']) ? 'has-error' : ''; ?>">
                            <label for="virementTitulaire">Titulaire du compte</label>
                            <input type="text" id="virementTitulaire" name="virementTitulaire" value="<?php echo e($paiement['virementTitulaire']); ?>" placeholder="Ex : Mariem Jlassi" data-rules="required|min:3|lettres">
                            <?php echo erreur('virementTitulaire', $erreurs); ?>
                        </div>
                        <div class="form-group <?php echo isset($erreurs['virementRib']) ? 'has-error' : ''; ?>">
                            <label for="virementRib">Votre RIB (20 chiffres)</label>
                            <input type="text" id="virementRib" name="virementRib" inputmode="numeric" maxlength="26" placeholder="Ex : 08 006 0123456789012 34" data-rules="required|rib">
                            <?php echo erreur('virementRib', $erreurs, "Pour reconnaître votre virement. Il n'est pas enregistré."); ?>
                        </div>
                    </div>
                </fieldset>

                <!-- Paiement à la livraison -->
                <fieldset class="pay-panel" data-pay-panel="Paiement à la livraison" <?php echo $mode === 'Paiement à la livraison' ? '' : 'disabled hidden'; ?>>
                    <legend class="sr-only">Paiement à la livraison</legend>
                    <p class="pay-cash"><?php echo icon('cash', 20); ?> Préparez <strong><?php echo prix($panier['total']); ?></strong> en espèces : vous payez le livreur à la réception du colis.</p>
                </fieldset>

                <p class="secure-note"><?php echo icon('lock', 16); ?> Paiement simulé pour le projet : le numéro de carte, le CVV et le RIB ne sont jamais enregistrés.</p>
            </section>
        </div>

        <aside class="card summary"> <!-- colonne de droite : récapitulatif -->
            <h2>Votre commande</h2>
            <?php foreach ($panier['lignes'] as $l): ?>
                <div class="mini-line">
                    <img src="<?php echo IMG_URL . e($l['image']); ?>" alt="" width="52" height="52">
                    <div><?php echo e($l['nom']); ?><br><small><?php echo $l['quantite']; ?> × <?php echo prix($l['prix']); ?></small></div>
                    <strong><?php echo prix($l['totalLigne']); ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="summary-line marge-haut-petite"><span>Sous-total</span><strong><?php echo prix($panier['sousTotal']); ?></strong></div>
            <div class="summary-line"><span>Livraison</span><strong><?php echo $panier['frais'] ? prix($panier['frais']) : 'Gratuite'; ?></strong></div>
            <div class="summary-line summary-total"><span>Total</span><strong><?php echo prix($panier['total']); ?></strong></div>
            <!-- le texte du bouton suit le mode choisi (paiement.js) -->
            <button type="submit" class="btn btn-primary btn-block pay-submit" data-total="<?php echo e(prix($panier['total'])); ?>"><?php echo icon('lock', 18); ?> <span data-submit-label><?php echo $texteBouton; ?></span></button>
            <a href="panier.php" class="btn btn-ghost btn-block marge-haut-petite">Modifier le panier</a>
        </aside>
    </form>

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
