<?php
declare(strict_types=1);
// FrontOffice : espace de l'agriculteur (ses exploitations et ses parcelles)
// index.php?controller=dashboard|exploitations|parcelles|reports&action=...
require_once __DIR__.'/../config.php';
require_once __DIR__.'/models/User.php';
require_once __DIR__.'/models/Exploitation.php';
require_once __DIR__.'/models/Parcelle.php';
require_once __DIR__.'/views/layout.php';
require_once __DIR__.'/controllers/AuthController.php';
require_once __DIR__.'/controllers/DashboardController.php';
require_once __DIR__.'/controllers/ExploitationController.php';
require_once __DIR__.'/controllers/ParcelleController.php';
require_once __DIR__.'/controllers/ReportsController.php';

// L'administrateur travaille dans le BackOffice : on l'y envoie sur la même page
if (isAdmin() && ($_GET['controller']??'')!=='auth') {
    $params = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
    redirect('../BackOffice/index.php' . $params);
}

$crud=['index','create','store','edit','update','delete'];
lancerRouteur([
 'auth'=>['login','authenticate','register','storeRegistration','logout'],
 'dashboard'=>['index'],
 'users'=>$crud,   // réservé à l'administrateur : un agriculteur voit « Accès refusé »
 'exploitations'=>$crud,
 'parcelles'=>$crud,
 'reports'=>['statistics','recommendations'],
],[
 'auth'=>'AuthController', 'dashboard'=>'DashboardController', 'exploitations'=>'ExploitationController',
 'parcelles'=>'ParcelleController', 'reports'=>'ReportsController',
]);
