<?php
declare(strict_types=1);

// =========================================================
// views/FrontOffice/blog/index.php : entrée du FrontOffice du Blog (visiteurs et membres)
//   index.php                  → le blog (blog.php)
//   index.php?page=espace      → espace agricole et profil (espace.php)
//   index.php?page=assistant   → assistant agricole (assistant.php)
//   index.php/api/...          → API JSON appelée par les fichiers JavaScript de assets/blog/js/
// =========================================================
use App\Controllers\{AuthBlogController, ProfileController, BlogController, BlogSocialController};
use App\Core\{RouterBlog, SessionGuard};

require_once __DIR__ . '/../../../config/blog.php';
$path = cheminApi();
$method = $_SERVER['REQUEST_METHOD'];

// 1. Une page HTML (liste blanche : jamais un nom de fichier reçu du navigateur)
if ($path === '' || $path === '/') {
    $pages = ['blog', 'espace', 'assistant'];
    $page = in_array($_GET['page'] ?? '', $pages, true) ? $_GET['page'] : 'blog';
    require __DIR__ . '/' . $page . '.php';
    return;
}

// 2. L'API JSON
require __DIR__ . '/../../../controllers/FrontOffice/blog/oauth.php';
require __DIR__ . '/../../../controllers/FrontOffice/blog/workspace.php';

try {
    if (!str_starts_with((string)$path, '/api/') && !str_starts_with((string)$path, '/auth/')) {
        send(404, ['error'=>'Page introuvable.']);
    }
    SessionGuard::start(); // cookie durci, expiration par inactivité, durée de vie maximale
    if ($method === 'GET' && preg_match('~^/auth/(google|microsoft)(/callback)?$~D', $path, $match)) {
        oauth($match[1], isset($match[2]));
    }

    // L'envoi d'un média (multipart) est traité hors du routeur JSON, avec les mêmes contrôles (session, CSRF).
    if ($method === 'POST' && $path === '/api/blog/upload') BlogController::uploadMembre();

    // ---- Table des routes : méthode, chemin, contrôleur, options (auth, permission, allowReset, limit) ----
    $router = new RouterBlog();
    // Authentification et compte
    $router->add('GET',  '/api/account',  [AuthBlogController::class, 'account'],  ['auth'=>false, 'allowReset'=>true]);
    // Intégration : connexion, inscription et mot de passe se font dans le module Utilisateurs (compte commun)
    $compteCommun = static fn() => send(409, ['error' => 'La connexion se fait sur la page commune TERRAQ.', 'url' => terraqUrlConnexion(blogUrl('index.php?page=espace#compte'))]);
    $router->add('POST', '/api/register', $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/login',    $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/forgot-password', $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/reset-password', $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/logout',   [AuthBlogController::class, 'logout'],   ['allowReset'=>true]);
    $router->add('POST', '/api/password', $compteCommun, ['allowReset'=>true]);
    $router->add('POST', '/api/profile',  [ProfileController::class, 'update']);
    // Blog : lecture publique, articles du membre connecté, likes et commentaires
    $router->add('GET', '/api/blog', [BlogController::class, 'listing'], ['auth'=>false]);
    $router->add('GET', '/api/blog/mine', [BlogController::class, 'mine']);
    $router->add('GET', '/api/blog/comments', [BlogSocialController::class, 'comments'], ['auth'=>false]);
    $router->add('GET', '/api/blog/likes', [BlogSocialController::class, 'mine']);
    $router->add('POST', '/api/blog/social', [BlogSocialController::class, 'mutate'], ['limit'=>4096]);
    $router->add('POST', '/api/blog/manage', [BlogController::class, 'mutate'], ['limit'=>128000]);
    // Espace agricole et assistant
    $router->add('GET',  '/api/workspace', static fn(array $c) => send(200, workspace($c['user'])));
    $router->add('POST', '/api/workspace', static fn(array $c) => saveWorkspace($c['user'], $c['data']));
    $router->add('GET',  '/api/plot', static function (array $c): void {
        $id = filter_var($c['query']['id'] ?? null, FILTER_VALIDATE_INT);
        $plot = $id ? farmerPlot($id, (int)$c['user']['id']) : null;
        if (!$plot) send(404, ['error'=>'Parcelle introuvable.']);
        $plot['water'] = (float)query("SELECT COALESCE(SUM(volume),0) FROM consommation WHERE parcelle_id=? AND LEFT(date_releve,7)=DATE_FORMAT(CURDATE(),'%Y-%m')", [$id])->fetchColumn();
        send(200, ['plot'=>$plot]);
    });
    $router->add('GET',  '/api/status', static fn(array $c) => send(200, ['ready'=>$c['user'] !== null && setting('OPENAI_API_KEY') !== '', 'loginRequired'=>$c['user'] === null]), ['auth'=>false]);
    $router->add('POST', '/api/chat', static function (array $c): void {
        require __DIR__ . '/../../../controllers/FrontOffice/blog/assistant.php';
        chat($c['data'], (int)$c['user']['id']);
    }, ['limit'=>65536]);

    $router->dispatch($method, (string)$path);
} catch (Throwable $error) {
    erreurServeur($error);
}
