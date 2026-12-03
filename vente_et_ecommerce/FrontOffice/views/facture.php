<?php
// =========================================================
// facture.php : le client télécharge la facture PDF de sa commande
// Adresse : facture.php?ref=TQ-1002   (ajouter &dl=1 pour forcer le téléchargement)
// Règle d'accès : seulement pour l'e-mail du client (session), jamais pour une autre personne
// =========================================================
require_once __DIR__ . '/../../config.php';                           // session sécurisée + prix()
require_once __DIR__ . '/../controllers/FactureController.php';       // génération du PDF

$factureC = new FactureController();                                  // nouvel objet FactureController
$reference = trim($_GET['ref'] ?? '');                                // référence demandée
$email = $_SESSION['emailClient'] ?? '';                              // e-mail mémorisé par « Mes commandes » / « Mon espace »

$commande = $factureC->commandePourClient($reference, $email);        // contrôle : est-ce bien sa commande ?
if (!$commande && in_array($reference, $_SESSION['mesCommandes'] ?? [], true)) { // ou une commande qu'il vient de passer
    $commande = (new ECommerceController())->getCommande($reference);
}
if (!$commande) {
    flash("Facture introuvable : recherchez d'abord vos commandes avec votre e-mail.", 'error');
    rediriger('ecommerce.php');                                       // retour au suivi des commandes
}

$factureC->envoyer($commande, isset($_GET['dl']));                    // construit et envoie le PDF (puis arrête le script)
