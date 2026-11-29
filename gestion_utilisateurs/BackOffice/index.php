<?php
// =========================================================
// Point d'entrée unique du BackOffice
// Exemple : index.php?page=utilisateurs  →  UtilisateurAdminController->index()
// =========================================================

require_once __DIR__ . '/../config.php';  // on charge le fichier config.php
require_once __DIR__ . '/../Securite.php';  // on charge le fichier Securite.php
require_once __DIR__ . '/../FrontOffice/controllers/AuthController.php';   // vérifie aussi la session
require_once __DIR__ . '/../FrontOffice/views/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../FrontOffice/views/includes/helpers.php';  // on inclut le bloc commun « helpers »
require_once __DIR__ . '/helpers.php';  // on charge le fichier helpers.php
require_once __DIR__ . '/controllers/Controller.php';  // on charge le fichier Controller.php

$routes = require __DIR__ . '/routes.php';

$page = $_GET['page'] ?? 'dashboard';  // valeur lue dans l'adresse (?...=)

// Page inconnue → tableau de bord
if (!isset($routes[$page])) {
    flash("La page demandée n'existe pas.", 'error');  // message affiché une seule fois sur la page suivante
    rediriger(url('dashboard'));  // redirection vers une autre page
}

[$classe, $methode] = $routes[$page];

require_once __DIR__ . '/controllers/' . $classe . '.php';

$controleur = new $classe();
$controleur->$methode();
