<?php
declare(strict_types=1);

/**
 * Routage commun à FrontOffice/index.php et BackOffice/index.php : index.php?controller=...&action=...
 * Vérifie le jeton CSRF, la page demandée, la méthode HTTP et la connexion, puis appelle l'action du contrôleur.
 * @param array $routes      actions autorisées par contrôleur
 * @param array $controleurs classe de chaque contrôleur
 */
function lancerRouteur(array $routes, array $controleurs): void
{
    if ($_SERVER['REQUEST_METHOD']==='POST') verifyCsrf();
    $controller=(string)($_GET['controller']??'dashboard');
    $action=(string)($_GET['action']??'index');
    if (!isset($routes[$controller]) || !in_array($action,$routes[$controller],true)) renderError('Page introuvable.',404);
    $postOnly=['authenticate','storeRegistration','logout','store','update','delete'];
    if (in_array($action,$postOnly,true) && $_SERVER['REQUEST_METHOD']!=='POST') renderError('Méthode HTTP non autorisée.',405);
    $publicActions=['login','authenticate','register','storeRegistration'];
    if (!($controller==='auth' && in_array($action,$publicActions,true))) requireLogin();
    if ($controller==='users') { requireAdmin(); redirect(terraqUrl('gestion_utilisateurs/BackOffice/index.php')); } // intégration : comptes gérés par le module Utilisateurs
    $classe=$controleurs[$controller];
    $instance=new $classe();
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
}
