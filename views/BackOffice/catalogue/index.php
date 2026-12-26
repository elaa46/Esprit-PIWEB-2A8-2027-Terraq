<?php
// =========================================================
// Point d'entrée UNIQUE du BackOffice (atelier Intégration Template, partie 2)
// Exemple : index.php?page=produits  ->  ProduitAdminController->index()
// =========================================================

declare(strict_types=1);                                              // PHP vérifie plus strictement les types

require_once __DIR__ . '/../../../config/catalogue.php';                              // 1-2-3 : session sécurisée, expiration, en-têtes HTTP
require_once __DIR__ . '/../../FrontOffice/catalogue/includes/icons.php';    // fonction icon() (icônes SVG)
require_once __DIR__ . '/helpers.php';                                // isActive(), url(), erreurChamp()
require_once __DIR__ . '/../../../controllers/BackOffice/catalogue/ControllerCatalogue.php';                 // contrôleur de base (render, contrôle d'accès)

$routes = require __DIR__ . '/routes.php';                            // table de routage : page => [Contrôleur, méthode]

$page = $_GET['page'] ?? 'dashboard';                                 // page demandée (dashboard par défaut)

if (!isset($routes[$page])) {                                         // page inconnue ?
    flash("La page demandée n'existe pas.", 'error');                 // message
    rediriger('index.php?page=dashboard');                            // retour au tableau de bord
}

[$classe, $methode] = $routes[$page];                                 // ex : ['ProduitAdminController', 'index']

require_once __DIR__ . '/../../../controllers/BackOffice/catalogue/' . $classe . '.php';            // on charge le fichier du contrôleur

$controleur = new $classe();                                          // on crée le contrôleur (son constructeur vérifie l'accès)
$controleur->$methode();                                              // on appelle la méthode de la page
