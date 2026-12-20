<?php
declare(strict_types=1);
// BackOffice : l'administrateur (rôle ADMIN vérifié ici, à chaque page) gère les exploitations et les parcelles de TOUS les agriculteurs.
// Mêmes contrôleurs et modèles que le FrontOffice (une seule logique métier) ; les vues sont dans BackOffice/views/.
// index.php?controller=dashboard|exploitations|parcelles|reports|users&action=...
require_once __DIR__.'/../config.php';
terraqExigerRole(['ADMIN']);
require_once __DIR__.'/../FrontOffice/models/User.php';
require_once __DIR__.'/../FrontOffice/models/Exploitation.php';
require_once __DIR__.'/../FrontOffice/models/Parcelle.php';
require_once __DIR__.'/views/layout.php';
require_once __DIR__.'/../FrontOffice/controllers/AuthController.php';
require_once __DIR__.'/../FrontOffice/controllers/ExploitationController.php';
require_once __DIR__.'/../FrontOffice/controllers/ParcelleController.php';
require_once __DIR__.'/../FrontOffice/controllers/ReportsController.php';
require_once __DIR__.'/controllers/DashboardAdminController.php';
require_once __DIR__.'/controllers/UserController.php';

$crud=['index','create','store','edit','update','delete'];
lancerRouteur([
 'auth'=>['logout'],
 'dashboard'=>['index'],
 'users'=>$crud,
 'exploitations'=>$crud,
 'parcelles'=>$crud,
 'reports'=>['statistics','recommendations'],
],[
 'auth'=>'AuthController', 'dashboard'=>'DashboardAdminController', 'users'=>'UserController',
 'exploitations'=>'ExploitationController', 'parcelles'=>'ParcelleController', 'reports'=>'ReportsController',
]);
