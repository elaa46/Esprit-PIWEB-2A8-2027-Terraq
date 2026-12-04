<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/Controller/oauth.php';
require __DIR__ . '/Controller/workspace.php';

use App\Controllers\{AuthController, ProfileController, UserController, AgricultureController, BlogController, BlogSocialController};
use App\Core\{Authz, Router, SessionGuard};

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Opener-Policy: same-origin');
if (str_starts_with(origin(), 'https://')) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$originHost = parse_url(origin(), PHP_URL_HOST);
$originPort = parse_url(origin(), PHP_URL_PORT);
$host = $originHost . ($originPort ? ':' . $originPort : '');
if (($_SERVER['HTTP_HOST'] ?? '') !== $host) {
    if (in_array($method, ['GET','HEAD'], true)) go(origin() . '/');
    send(403, ['error'=>'Adresse du serveur invalide.']);
}

$assets = [
    '/' => ['blog.html','text/html'], '/index.html' => ['index.html','text/html'],
    '/assistant.html' => ['assistant.html','text/html'], '/blog.html' => ['blog.html','text/html'], '/blog.js' => ['blog.js','text/javascript'], '/blog-social.js' => ['blog-social.js','text/javascript'], '/blog.css' => ['blog.css','text/css'],
    '/portal.css' => ['portal.css','text/css'], '/style.css' => ['style.css','text/css'],
    '/portal.js' => ['portal.js','text/javascript'], '/script.js' => ['script.js','text/javascript'],
    '/workspace.js' => ['workspace.js','text/javascript'],
    '/validation.js' => ['validation.js','text/javascript'], '/users.js' => ['users.js','text/javascript'], '/agriculture-admin.js' => ['agriculture-admin.js','text/javascript']
];
if (preg_match('~^/media/([a-f0-9]{32}\.(?:jpg|png|webp|mp4|webm))$~D', (string)$path, $mediaMatch) && in_array($method, ['GET','HEAD'], true)) {
    $file=__DIR__ . '/View/media/' . $mediaMatch[1];
    if (!is_file($file)) { http_response_code(404); return; }
    $extension=strtolower(pathinfo($file,PATHINFO_EXTENSION));
    $mimes=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','mp4'=>'video/mp4','webm'=>'video/webm'];
    header('Content-Type: '.$mimes[$extension]);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    if ($method==='GET') readfile($file);
    return;
}// Intégration : le design commun TERRAQ est dans ../assets/css (partagé par tous les modules)
$terraqCss = ['/terraq-theme.css' => '/../assets/css/terraq-theme.css', '/terraq-blog.css' => '/../assets/css/modules/blog.css'];
if (isset($terraqCss[$path]) && in_array($method, ['GET','HEAD'], true)) {
    header('Content-Type: text/css; charset=utf-8');
    if ($method === 'GET') readfile(__DIR__ . $terraqCss[$path]);
    return;
}
if (isset($assets[$path]) && in_array($method, ['GET','HEAD'], true)) {
    [$file, $type] = $assets[$path];
    header('Content-Type: ' . $type . '; charset=utf-8');
    if ($method === 'GET') readfile(__DIR__ . '/View/' . $file);
    return;
}

try {
    if (!str_starts_with((string)$path, '/api/') && !str_starts_with((string)$path, '/auth/')) {
        send(404, ['error'=>'Page introuvable.']);
    }
    SessionGuard::start(); // cookie durci, expiration par inactivité, durée de vie maximale
    if ($method === 'GET' && preg_match('~^/auth/(google|microsoft)(/callback)?$~D', $path, $match)) {
        oauth($match[1], isset($match[2]));
    }

    // Multipart upload is processed outside the JSON-only router, preserving session and CSRF guards.
    if ($method === 'POST' && $path === '/api/blog/upload') {
        $uploadUser=Authz::decorate(currentUser());
        if ($uploadUser===null) send(401,['error'=>'Connectez-vous pour envoyer un média.']);
        if ($uploadUser['must_change_password']) send(403,['error'=>'Changez votre mot de passe avant de publier.']);
        BlogController::upload($uploadUser);
    }
    // ---- Table des routes : méthode, chemin, contrôleur, options (auth, permission, allowReset, limit) ----
    $router = new Router();
    // Authentification et compte
    $router->add('GET',  '/api/account',  [AuthController::class, 'account'],  ['auth'=>false, 'allowReset'=>true]);
    $router->add('POST', '/api/register', [AuthController::class, 'register'], ['auth'=>false]);
    $router->add('POST', '/api/login',    [AuthController::class, 'login'],    ['auth'=>false]);
    $router->add('POST', '/api/forgot-password', [AuthController::class, 'forgotPassword'], ['auth'=>false]);
    $router->add('POST', '/api/reset-password', [AuthController::class, 'resetForgotPassword'], ['auth'=>false]);
    $router->add('POST', '/api/logout',   [AuthController::class, 'logout'],   ['allowReset'=>true]);
    $router->add('POST', '/api/password', [AuthController::class, 'changePassword'], ['allowReset'=>true]);
    $router->add('POST', '/api/profile',  [ProfileController::class, 'update']);
    // Gestion des utilisateurs (CRUD) : réservée au rôle administrateur
    $router->add('GET',    '/api/users',        [UserController::class, 'index'],  ['permission'=>'users.manage']);
    $router->add('GET',    '/api/users/{id}',   [UserController::class, 'show'],   ['permission'=>'users.manage']);
    $router->add('POST',   '/api/users',        [UserController::class, 'store'],  ['permission'=>'users.manage']);
    $router->add('PUT',    '/api/users/{id}',   [UserController::class, 'update'], ['permission'=>'users.manage']);
    $router->add('DELETE', '/api/users/{id}',   [UserController::class, 'destroy'],['permission'=>'users.manage']);
    $router->add('POST',   '/api/users/{id}/reset-password', [UserController::class, 'resetPassword'], ['permission'=>'users.manage']);
    $router->add('GET',    '/api/audit',        [UserController::class, 'audit'],  ['permission'=>'users.audit']);
    // Suivi 2 : CRUD Back Office des deux entités liées (exploitation/parcelle)
    $router->add('GET', '/api/admin/agriculture', [AgricultureController::class, 'index'], ['permission'=>'users.manage']);
    $router->add('POST', '/api/admin/agriculture', [AgricultureController::class, 'mutate'], ['permission'=>'users.manage']);
    // Blog: consultation publique et gestion administrateur (articles et types)
    $router->add('GET', '/api/blog', [BlogController::class, 'listing'], ['auth'=>false]);
    $router->add('GET', '/api/admin/blog', [BlogController::class, 'administration'], ['permission'=>'users.manage']);
    $router->add('GET', '/api/blog/mine', [BlogController::class, 'mine']);
    $router->add('GET', '/api/blog/comments', [BlogSocialController::class, 'comments'], ['auth'=>false]);
    $router->add('GET', '/api/blog/likes', [BlogSocialController::class, 'mine']);
    $router->add('POST', '/api/blog/social', [BlogSocialController::class, 'mutate'], ['limit'=>4096]);
    $router->add('POST', '/api/blog/manage', [BlogController::class, 'mutate'], ['limit'=>128000]);
    $router->add('POST', '/api/admin/blog', [BlogController::class, 'mutate'], ['permission'=>'users.manage', 'limit'=>128000]);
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
        require __DIR__ . '/Controller/assistant.php';
        chat($c['data'], (int)$c['user']['id']);
    }, ['limit'=>65536]);

    $router->dispatch($method, (string)$path);
} catch (Throwable $error) {
    error_log('TERRAQ: ' . $error::class . ' ' . $error->getMessage() . ' @ ' . basename($error->getFile()) . ':' . $error->getLine());
    send(500, ['error'=>'Service temporairement indisponible.']);
}
