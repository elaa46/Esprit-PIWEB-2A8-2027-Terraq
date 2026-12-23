<?php
// =========================================================
// couleurs-roles.php : feuille de style (CSS) écrite par PHP
// L'administrateur choisit la couleur de chaque rôle : elle est dans la base de données.
// Ce fichier écrit une classe par rôle, par exemple :  .role-3 { --role: #A16207; }
// Les pages utilisent seulement la classe "role-3" : pas de CSS dans le HTML.
// =========================================================
require_once __DIR__ . '/../../../config/utilisateurs.php';
require_once __DIR__ . '/../../../controllers/FrontOffice/utilisateurs/RoleController.php';

header('Content-Type: text/css; charset=utf-8');                      // ce fichier est du CSS, pas une page

$roleC = new RoleController();
foreach ($roleC->lister() as $r) {
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $r['couleur'])) {           // sécurité : seulement une vraie couleur #RRGGBB
        echo '.role-' . $r['idRole'] . ' { --role: ' . $r['couleur'] . "; }\n";
    }
}
