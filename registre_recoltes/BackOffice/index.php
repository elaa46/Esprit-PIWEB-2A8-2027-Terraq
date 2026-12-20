<?php
// L'administrateur (rôle ADMIN vérifié ici et dans AdministrationController) choisit un agriculteur (page=admin),
// puis fait le CRUD complet de son registre (?owner=...) avec les MÊMES vues que lui : FrontOffice/views/pages/.
// =========================================================
// BackOffice/index.php : administration des registres (routeur MVC)
//   index.php?page=admin                                                                → choisir un agriculteur
//   index.php?page=accueil | registre | recolte | fiche | categories | categorie&owner= → gérer son registre
// =========================================================
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../FrontOffice/controllers/EspaceController.php';
require_once __DIR__ . '/controllers/AdministrationController.php';

// 1. Accès : rôle Administrateur à CHAQUE page (sinon page 403 commune)
terraqExigerRole(ROLES_ADMIN);
$compte = terraqCompte();
$administration = new AdministrationController();

// 2. Quel registre ? Celui de l'agriculteur choisi. Sans agriculteur, on affiche la liste.
$choisi = $administration->agriculteurChoisi();
$page = $_GET['page'] ?? 'accueil';
if (!is_string($page) || !isset(EspaceController::TITRES[$page])) {
    $page = $page === 'admin' ? 'admin' : 'accueil';
}
if (!$choisi) {
    $page = 'admin';
}
$adminMode = $page !== 'admin';                     // true : url() garde ?owner= dans tous les liens
$owner = $choisi ? (int) $choisi['id'] : 0;
$nomProprietaire = $choisi ? $choisi['nom'] : '';
$erreurs = [];
$saisie = [];

// 3. Formulaires envoyés (POST), puis données de la page demandée
if ($page === 'admin') {
    $donnees = $administration->liste();
} else {
    $espace = new EspaceController(new RegistreController($owner));
    [$page, $erreurs, $saisie] = $espace->traiterFormulaire($page);
    $donnees = $espace->donnees($page);
}
extract($donnees);   // ['categories' => ...] devient la variable $categories de la vue

// 4. Affichage : layout du BackOffice + page
require __DIR__ . '/views/layout.php';
