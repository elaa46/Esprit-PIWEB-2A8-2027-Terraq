<?php
// =========================================================
// deconnexion.php : ferme la session puis renvoie vers la connexion
// =========================================================
require_once __DIR__ . '/../../../config/boutique.php';                           // session
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // logout()

(new AuthBoutiqueController())->logout();                                     // vide $_SESSION + supprime le cookie + session_destroy()
terraqDemarrerSession();                                                    // nouvelle session vide (pour le message)
flash("Vous êtes déconnecté. À bientôt !");                           // message affiché sur la page suivante
rediriger('connexion.php');                                           // retour à la connexion
