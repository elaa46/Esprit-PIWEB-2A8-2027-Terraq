<?php
// =========================================================
// Point d'entrée UNIQUE du BackOffice (atelier Intégration Template, partie 2)
// Exemple : index.php?page=ventes  ->  VenteAdminController->index()
// =========================================================

declare(strict_types=1);                                              // contrôle plus strict des types

require_once __DIR__ . '/../../../config/boutique.php';                              // session sécurisée, expiration, en-têtes HTTP
require_once __DIR__ . '/../../FrontOffice/boutique/includes/icons.php';    // icon() et badgeStatut()
require_once __DIR__ . '/helpers.php';                                // isActive(), url(), erreurChamp()
require_once __DIR__ . '/../../../controllers/BackOffice/boutique/ControllerBoutique.php';                 // contrôleur de base

$routes = require __DIR__ . '/routes.php';                            // page => [Contrôleur, méthode]

$page = $_GET['page'] ?? 'dashboard';                                 // page demandée

if (!isset($routes[$page])) {                                         // page inconnue
    flash("La page demandée n'existe pas.", 'error');  // message affiché une seule fois sur la page suivante
    rediriger('index.php?page=dashboard');  // redirection vers une autre page
}

$classe = $routes[$page][0];                                         // ex : 'VenteAdminController'
$methode = $routes[$page][1];                                        // ex : 'index'

require_once __DIR__ . '/../../../controllers/BackOffice/boutique/' . $classe . '.php';            // fichier du contrôleur

$controleur = new $classe();                                          // le constructeur vérifie l'accès admin
$controleur->$methode();                                              // on affiche la page
