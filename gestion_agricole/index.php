<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
require_once __DIR__.'/model/User.php';
require_once __DIR__.'/model/Exploitation.php';
require_once __DIR__.'/model/Parcelle.php';
require_once __DIR__.'/view/admin/layout.php';
require_once __DIR__.'/view/farmer/layout.php';
require_once __DIR__.'/controller/AuthController.php';
require_once __DIR__.'/controller/DashboardController.php';
require_once __DIR__.'/controller/UserController.php';
require_once __DIR__.'/controller/ExploitationController.php';
require_once __DIR__.'/controller/ParcelleController.php';
require_once __DIR__.'/controller/ReportsController.php';

if ($_SERVER['REQUEST_METHOD']==='POST') verifyCsrf();
$controller=(string)($_GET['controller']??'dashboard');
$action=(string)($_GET['action']??'index');
$routes=[
 'auth'=>['login','authenticate','register','storeRegistration','logout'],
 'dashboard'=>['index'],
 'users'=>['index','create','store','edit','update','delete'],
 'exploitations'=>['index','create','store','edit','update','delete'],
 'parcelles'=>['index','create','store','edit','update','delete'],
 'reports'=>['statistics','recommendations'],
];
if (!isset($routes[$controller]) || !in_array($action,$routes[$controller],true)) renderError('Page introuvable.',404);
$postOnly=['authenticate','storeRegistration','logout','store','update','delete'];
if (in_array($action,$postOnly,true) && $_SERVER['REQUEST_METHOD']!=='POST') renderError('Méthode HTTP non autorisée.',405);
$publicActions=['login','authenticate','register','storeRegistration'];
if (!($controller==='auth' && in_array($action,$publicActions,true))) requireLogin();
if ($controller==='users') { requireAdmin(); redirect(terraqUrl('gestion_utilisateurs/BackOffice/index.php')); } // intégration : comptes gérés par le module Utilisateurs
if (isAdmin() && $controller!=='auth' && $controller!=='users' && $controller!=='dashboard' && !in_array($controller,['exploitations','parcelles','reports'],true)) requireAdmin();
$instance=match($controller) {
 'auth'=>new AuthController(), 'dashboard'=>new DashboardController(), 'users'=>new UserController(),
 'exploitations'=>new ExploitationController(), 'parcelles'=>new ParcelleController(), 'reports'=>new ReportsController(),
};
try { $instance->$action(); }
catch (PDOException $e) {
    error_log('[Gestion Agricole PDO] ' . $e->getMessage());
    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $message = 'Une erreur de base de données est survenue. Vérifiez la base gestion_agricole.';
    if ($isLocal) {
        $message .= ' Détail technique : ' . $e->getMessage() . ' — essayez repair_database.php après connexion comme administrateur.';
    }
    renderError($message,500);
}
