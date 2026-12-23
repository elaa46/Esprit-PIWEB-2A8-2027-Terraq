<?php

// Table de routage : clé de page (?page=...) => [Contrôleur, méthode]
return [
    'signin'               => ['SigninUtilisateursController', 'index'],
    'logout'               => ['SigninUtilisateursController', 'logout'],

    'dashboard'            => ['DashboardUtilisateursController', 'index'],

    'utilisateurs'         => ['UtilisateurAdminController', 'index'],
    'utilisateur-voir'     => ['UtilisateurAdminController', 'voir'],
    'utilisateur-ajouter'  => ['UtilisateurAdminController', 'ajouter'],
    'utilisateur-modifier' => ['UtilisateurAdminController', 'modifier'],
    'utilisateur-statut'   => ['UtilisateurAdminController', 'statut'],
    'utilisateur-supprimer'=> ['UtilisateurAdminController', 'supprimer'],

    'roles'                => ['RoleAdminController', 'index'],
    'role-ajouter'         => ['RoleAdminController', 'ajouter'],
    'role-modifier'        => ['RoleAdminController', 'modifier'],
    'role-supprimer'       => ['RoleAdminController', 'supprimer'],

    'journal'              => ['JournalAdminController', 'index'],
];
