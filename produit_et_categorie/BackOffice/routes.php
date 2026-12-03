<?php

// Table de routage : clé de page (?page=...) => [Contrôleur, méthode]
return [
    'signin'              => ['SigninController', 'index'],
    'logout'              => ['SigninController', 'logout'],

    'dashboard'           => ['DashboardController', 'index'],

    'categories'          => ['CategorieAdminController', 'index'],
    'categorie-ajouter'   => ['CategorieAdminController', 'ajouter'],
    'categorie-modifier'  => ['CategorieAdminController', 'modifier'],
    'categorie-supprimer' => ['CategorieAdminController', 'supprimer'],

    'produits'            => ['ProduitAdminController', 'index'],
    'produit-ajouter'     => ['ProduitAdminController', 'ajouter'],
    'produit-modifier'    => ['ProduitAdminController', 'modifier'],
    'produit-supprimer'   => ['ProduitAdminController', 'supprimer'],
    'produit-visibilite'  => ['ProduitAdminController', 'visibilite'],
];
