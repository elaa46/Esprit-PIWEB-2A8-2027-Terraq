<?php
declare(strict_types=1);

// =========================================================
// FrontOffice/index.php : pages et routes des visiteurs et des membres
// Appelé par router.php, qui a déjà chargé config.php et calculé $path et $method.
// Le BackOffice (administrateur) a son propre fichier : BackOffice/index.php
// =========================================================
use App\Controllers\{AuthController, ProfileController, BlogController, BlogSocialController};
use App\Core\{Router, SessionGuard};

if (!isset($path, $method)) { http_response_code(404); exit; } // jamais ouvert directement

require __DIR__ . '/controllers/oauth.php';
require __DIR__ . '/controllers/workspace.php';

$assets = [
    '/' => ['blog.html','text/html'], '/index.html' => ['index.html','text/html'],
    '/assistant.html' => ['assistant.html','text/html'], '/blog.html' => ['blog.html','text/html'],
    '/blog-commun.js' => ['blog-commun.js','text/javascript'], '/blog.js' => ['blog.js','text/javascript'], '/blog-social.js' => ['blog-social.js','text/javascript'], '/blog.css' => ['blog.css','text/css'],
    '/portal.css' => ['portal.css','text/css'], '/style.css' => ['style.css','text/css'],
    '/portal.js' => ['portal.js','text/javascript'], '/script.js' => ['script.js','text/javascript'],
    '/workspace.js' => ['workspace.js','text/javascript'],
    '/validation.js' => ['validation.js','text/javascript']
];
if (preg_match('~^/media/([a-f0-9]{32}\.(?:jpg|png|webp|mp4|webm))$~D', (string)$path, $mediaMatch) && in_array($method, ['GET','HEAD'], true)) {
    $file=__DIR__ . '/views/media/' . $mediaMatch[1];
    if (!is_file($file)) { http_response_code(404); return; }
    $extension=strtolower(pathinfo($file,PATHINFO_EXTENSION));
    $mimes=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','mp4'=>'video/mp4','webm'=>'video/webm'];
    header('Content-Type: '.$mimes[$extension]);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    if ($method==='GET') readfile($file);
    return;
}
// Intégration : le design commun TERRAQ est dans assets/css (partagé par tous les modules)
$terraqCss = ['/terraq-theme.css' => '/../../assets/css/terraq-theme.css', '/terraq-blog.css' => '/../../assets/css/modules/blog.css'];
if (isset($terraqCss[$path]) && in_array($method, ['GET','HEAD'], true)) {
    header('Content-Type: text/css; charset=utf-8');
    if ($method === 'GET') readfile(__DIR__ . $terraqCss[$path]);
    return;
}
if (isset($assets[$path]) && in_array($method, ['GET','HEAD'], true)) {
    [$file, $type] = $assets[$path];
    header('Content-Type: ' . $type . '; charset=utf-8');
    if ($method === 'GET') readfile(__DIR__ . '/views/' . $file);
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

    // L'envoi d'un média (multipart) est traité hors du routeur JSON, avec les mêmes contrôles (session, CSRF).
    if ($method === 'POST' && $path === '/api/blog/upload') BlogController::uploadMembre();

    // ---- Table des routes : méthode, chemin, contrôleur, options (auth, permission, allowReset, limit) ----
    $router = new Router();
    // Authentification et compte
    $router->add('GET',  '/api/account',  [AuthController::class, 'account'],  ['auth'=>false, 'allowReset'=>true]);
    // Intégration : connexion, inscription et mot de passe se font dans le module Utilisateurs (compte commun)
    $compteCommun = static fn() => send(409, ['error' => 'La connexion se fait sur la page commune TERRAQ.', 'url' => terraqUrlConnexion(terraqUrl('blog%20%28article-type%29/FrontOffice/index.html#compte'))]);
    $router->add('POST', '/api/register', $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/login',    $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/forgot-password', $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/reset-password', $compteCommun, ['auth'=>false]);
    $router->add('POST', '/api/logout',   [AuthController::class, 'logout'],   ['allowReset'=>true]);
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
        require __DIR__ . '/controllers/assistant.php';
        chat($c['data'], (int)$c['user']['id']);
    }, ['limit'=>65536]);

    $router->dispatch($method, (string)$path);
} catch (Throwable $error) {
    erreurServeur($error);
}
