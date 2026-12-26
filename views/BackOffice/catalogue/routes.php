<?php
// =========================================================
// routes.php : table de routage du BackOffice
// clé de page (?page=...) => [nom du contrôleur, nom de la méthode]
// =========================================================

return [
    'signin'              => ['SigninCatalogueController', 'index'],           // formulaire de connexion
    'logout'              => ['SigninCatalogueController', 'logout'],          // déconnexion

    'dashboard'           => ['DashboardCatalogueController', 'index'],        // tableau de bord

    'categories'          => ['CategorieAdminController', 'index'],   // READ   : liste des catégories
    'categorie-ajouter'   => ['CategorieAdminController', 'ajouter'], // CREATE : nouvelle catégorie
    'categorie-modifier'  => ['CategorieAdminController', 'modifier'], // UPDATE : modifier une catégorie
    'categorie-supprimer' => ['CategorieAdminController', 'supprimer'], // DELETE : supprimer une catégorie

    'produits'            => ['ProduitAdminController', 'index'],     // READ   : liste des produits
    'produit-ajouter'     => ['ProduitAdminController', 'ajouter'],   // CREATE : nouveau produit
    'produit-modifier'    => ['ProduitAdminController', 'modifier'],  // UPDATE : modifier un produit
    'produit-supprimer'   => ['ProduitAdminController', 'supprimer'], // DELETE : supprimer un produit
    'produit-visibilite'  => ['ProduitAdminController', 'visibilite'], // afficher / masquer sur le site
];
