<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

// La déconnexion se fait seulement en POST avec le jeton CSRF :
// un lien piégé sur un autre site ne peut pas déconnecter l'utilisateur.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Securite::verifierCsrf()) {  // contrôle du jeton CSRF
    AuthController::deconnecter();
}
rediriger('index.php');  // redirection vers une autre page
