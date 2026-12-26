<?php
declare(strict_types=1);

// =========================================================
// views/BackOffice/blog/index.php : entrée du BackOffice du Blog (rôle ADMIN)
//   index.php                    → types et articles (1 type → N articles)
//   index.php?page=exploitations → exploitations et parcelles du blog
//   index.php/api/admin/...      → API JSON appelée par blog-admin.js et agriculture-admin.js
// Les modèles sont les mêmes que pour le FrontOffice : une seule logique métier.
// =========================================================
use App\Controllers\{AgricultureController, BlogAdminController, BlogController};
use App\Core\{RouterBlog, SessionGuard};

require_once __DIR__ . '/../../../config/blog.php';
$path = cheminApi();
$method = $_SERVER['REQUEST_METHOD'];

// Pages HTML : rôle ADMIN obligatoire (visiteur → connexion, autre rôle → page 403)
if ($path === '' || $path === '/') {
    terraqExigerRole(['ADMIN']);
    $page = ($_GET['page'] ?? '') === 'exploitations' ? 'exploitations' : 'articles';
    require __DIR__ . '/' . $page . '.php';
    return;
}

try {
    if (!str_starts_with((string)$path, '/api/')) send(404, ['error'=>'Page introuvable.']);
    SessionGuard::start();
    if ($method === 'POST' && $path === '/api/blog/upload') BlogController::uploadMembre();

    // ---- Table des routes : la permission users.manage est réservée aux administrateurs ----
    $router = new RouterBlog();
    $admin = ['permission'=>'users.manage'];
    // Articles et types
    $router->add('GET',  '/api/admin/blog', [BlogAdminController::class, 'administration'], $admin);
    $router->add('POST', '/api/admin/blog', [BlogController::class, 'mutate'], $admin + ['limit'=>128000]);
    // Suivi 2 : CRUD des deux entités liées (exploitation/parcelle)
    $router->add('GET',  '/api/admin/agriculture', [AgricultureController::class, 'index'], $admin);
    $router->add('POST', '/api/admin/agriculture', [AgricultureController::class, 'mutate'], $admin);
    // Intégration : la gestion des utilisateurs (CRUD, rôles, journal) est faite par le module Utilisateurs
    $comptesCommuns = static fn() => send(410, ['error' => 'Les comptes se gèrent dans le BackOffice du module Utilisateurs.', 'url' => terraqUrl('views/BackOffice/utilisateurs/index.php')]);
    foreach (['/api/users', '/api/users/{id}', '/api/audit'] as $route) {
        foreach (['GET', 'POST', 'PUT', 'DELETE'] as $verbe) $router->add($verbe, $route, $comptesCommuns, $admin);
    }

    $router->dispatch($method, (string)$path);
} catch (Throwable $error) {
    erreurServeur($error);
}
