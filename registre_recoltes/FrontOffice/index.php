<?php
// =========================================================
// FrontOffice/index.php : « Mon registre », l'espace de l'agriculteur (routeur MVC)
//   index.php?page=accueil | registre | recolte | fiche | categories | categorie
// EspaceController prépare les données et traite les formulaires, les vues (views/pages/) affichent.
// =========================================================
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/controllers/EspaceController.php';

// 1. Accès : compte TERRAQ connecté avec le rôle Agriculteur ou Administrateur (sinon page 403 commune)
terraqExigerRole(ROLES_ESPACE);
$compte = terraqCompte();
$estAdmin = terraqARole(ROLES_ADMIN);

// 2. Quel registre ? Ici, toujours le sien (le registre d'un autre agriculteur se gère dans BackOffice/)
$owner = $compte['id'];
$adminMode = false;
$nomProprietaire = terraqNomComplet();

$espace = new EspaceController(new RegistreController($owner));
$page = $_GET['page'] ?? 'accueil';
if (!is_string($page) || !isset(EspaceController::TITRES[$page])) {
    $page = 'accueil';
}

// 3. Formulaires envoyés (POST), puis données de la page demandée
[$page, $erreurs, $saisie] = $espace->traiterFormulaire($page);
extract($espace->donnees($page));   // ['categories' => ...] devient la variable $categories de la vue

// 4. Affichage : layout commun (views/includes/) + page
require __DIR__ . '/views/layout.php';
