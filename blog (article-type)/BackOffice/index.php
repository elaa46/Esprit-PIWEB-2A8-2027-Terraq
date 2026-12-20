<?php
declare(strict_types=1);

// =========================================================
// BackOffice/index.php : pages et routes de l'ADMINISTRATEUR
// Appelé par router.php, qui a déjà chargé config.php et calculé $path et $method.
// Les modèles sont ceux du FrontOffice (FrontOffice/models) : une seule logique métier.
//   BackOffice/index.php                    → types et articles (1 type → N articles)
//   BackOffice/index.php?page=exploitations → exploitations et parcelles du blog
// =========================================================
use App\Controllers\{AgricultureController, BlogAdminController, BlogController};
use App\Core\{Router, SessionGuard};

if (!isset($path, $method)) { http_response_code(404); exit; } // jamais ouvert directement

// Fichiers JavaScript du BackOffice (les feuilles CSS sont celles du FrontOffice)
if ($method === 'GET' && in_array($path, ['/blog-admin.js', '/agriculture-admin.js'], true)) {
    header('Content-Type: text/javascript; charset=utf-8');
    readfile(__DIR__ . '/views' . $path);
    return;
}

// Pages HTML : rôle ADMIN obligatoire (visiteur → connexion, autre rôle → page 403)
if ($method === 'GET' && $path === '/') {
    terraqExigerRole(['ADMIN']);
    $page = ($_GET['page'] ?? '') === 'exploitations' ? 'exploitations' : 'articles';
    require __DIR__ . '/views/' . $page . '.php';
    return;
}

try {
    if (!str_starts_with((string)$path, '/api/')) send(404, ['error'=>'Page introuvable.']);
    SessionGuard::start();
    if ($method === 'POST' && $path === '/api/blog/upload') BlogController::uploadMembre();

    // ---- Table des routes : la permission users.manage est réservée aux administrateurs ----
    $router = new Router();
    $admin = ['permission'=>'users.manage'];
    // Articles et types
    $router->add('GET',  '/api/admin/blog', [BlogAdminController::class, 'administration'], $admin);
    $router->add('POST', '/api/admin/blog', [BlogController::class, 'mutate'], $admin + ['limit'=>128000]);
    // Suivi 2 : CRUD des deux entités liées (exploitation/parcelle)
    $router->add('GET',  '/api/admin/agriculture', [AgricultureController::class, 'index'], $admin);
    $router->add('POST', '/api/admin/agriculture', [AgricultureController::class, 'mutate'], $admin);
    // Intégration : la gestion des utilisateurs (CRUD, rôles, journal) est faite par le module Utilisateurs
    $comptesCommuns = static fn() => send(410, ['error' => 'Les comptes se gèrent dans le BackOffice du module Utilisateurs.', 'url' => terraqUrl('gestion_utilisateurs/BackOffice/index.php')]);
    foreach (['/api/users', '/api/users/{id}', '/api/audit'] as $route) {
        foreach (['GET', 'POST', 'PUT', 'DELETE'] as $verbe) $router->add($verbe, $route, $comptesCommuns, $admin);
    }

    $router->dispatch($method, (string)$path);
} catch (Throwable $error) {
    erreurServeur($error);
}
