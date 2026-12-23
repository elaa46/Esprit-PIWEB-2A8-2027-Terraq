<?php
// =========================================================
// VendeurController : lecture des vendeurs (fermes) + liste des villes
// =========================================================

require_once __DIR__ . '/../../../config/boutique.php';                           // connexion PDO

class VendeurController
{
    // Toutes les fermes (filtre "vendeur" de l'administration)
    public function tousLesVendeurs()
    {
        return config::getConnexion()->query("SELECT idVendeur, nom, ferme, ville FROM vendeur ORDER BY ferme")->fetchAll();  // on récupère toutes les lignes
    }

    // Villes proposées dans le formulaire de commande
    public static function villes()
    {
        return ['Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Bizerte', 'Sousse', 'Monastir', 'Mahdia',
                'Sfax', 'Kairouan', 'Gabès', 'Médenine', 'Tozeur', 'Gafsa', 'Béja', 'Jendouba', 'Le Kef'];
    }
}

?>
