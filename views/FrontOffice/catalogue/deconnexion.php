<?php
// =========================================================
// deconnexion.php : ferme la session puis renvoie vers la connexion
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // session
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/AuthCatalogueController.php';          // logout()

(new AuthCatalogueController())->logout();                                     // vide $_SESSION + supprime le cookie + session_destroy()
terraqDemarrerSession();                                                    // nouvelle session vide (pour le message)
flash("Vous êtes déconnecté. À bientôt !");                           // message affiché sur la page suivante
rediriger('connexion.php');                                           // retour à la connexion
