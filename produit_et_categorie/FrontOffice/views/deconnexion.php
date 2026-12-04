<?php
// =========================================================
// deconnexion.php : ferme la session puis renvoie vers la connexion
// =========================================================
require_once __DIR__ . '/../../config.php';                           // session
require_once __DIR__ . '/../controllers/AuthController.php';          // logout()

(new AuthController())->logout();                                     // vide $_SESSION + supprime le cookie + session_destroy()
demarrerSession();                                                    // nouvelle session vide (pour le message)
flash("Vous êtes déconnecté. À bientôt !");                           // message affiché sur la page suivante
rediriger('connexion.php');                                           // retour à la connexion
