<?php
// =========================================================
// routes.php : table de routage du BackOffice
// clé de page (?page=...) => [nom du contrôleur, nom de la méthode]
// =========================================================

return [
    'signin'             => ['SigninController', 'index'],            // connexion
    'logout'             => ['SigninController', 'logout'],           // déconnexion

    'dashboard'          => ['DashboardController', 'index'],         // tableau de bord

    'ventes'             => ['VenteAdminController', 'index'],        // READ   : liste des ventes
    'vente-ajouter'      => ['VenteAdminController', 'ajouter'],      // CREATE : nouvelle vente dans une commande
    'vente-modifier'     => ['VenteAdminController', 'modifier'],     // UPDATE : quantité / statut
    'vente-statut'       => ['VenteAdminController', 'statut'],       // UPDATE rapide du statut (liste)
    'vente-supprimer'    => ['VenteAdminController', 'supprimer'],    // DELETE
    'ventes-export'      => ['VenteAdminController', 'exporter'],     // AVANCÉ : export Excel (CSV) des ventes

    'commandes'          => ['CommandeAdminController', 'index'],     // READ   : liste des commandes (E-Commerce)
    'commande-voir'      => ['CommandeAdminController', 'voir'],      // READ   : détail + ses ventes (jointure)
    'commande-ajouter'   => ['CommandeAdminController', 'ajouter'],   // CREATE : commande saisie à la main
    'commande-modifier'  => ['CommandeAdminController', 'modifier'],  // UPDATE : coordonnées du client
    'commande-statut'    => ['CommandeAdminController', 'statut'],    // UPDATE rapide du statut
    'commande-supprimer' => ['CommandeAdminController', 'supprimer'], // DELETE (ses ventes partent avec)

    'produits'           => ['ProduitAdminController', 'index'],      // modération des offres
    'produit-basculer'   => ['ProduitAdminController', 'basculer'],   // publier / retirer
    'produit-supprimer'  => ['ProduitAdminController', 'supprimer'],  // supprimer une offre
];
