<?php
// =========================================================
// Point d'entrée unique du BackOffice
// Exemple : index.php?page=produits  →  ProduitAdminController->index()
// =========================================================

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../FrontOffice/views/includes/icons.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/controllers/Controller.php';

$routes = require __DIR__ . '/routes.php';

$page = $_GET['page'] ?? 'dashboard';

// Page inconnue → tableau de bord
if (!isset($routes[$page])) {
    flash("La page demandée n'existe pas.", 'error');
    rediriger('index.php?page=dashboard');
}

[$classe, $methode] = $routes[$page];

require_once __DIR__ . '/controllers/' . $classe . '.php';

$controleur = new $classe();
$controleur->$methode();
