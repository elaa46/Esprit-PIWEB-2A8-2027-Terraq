<?php
declare(strict_types=1);

// =========================================================
// router.php : porte d'entrée du module Blog
// Il reçoit TOUTES les requêtes (voir .htaccess), prépare la sécurité, puis donne la main à :
//   /FrontOffice/…  → FrontOffice/index.php (visiteurs et membres)
//   /BackOffice/…   → BackOffice/index.php  (administrateurs)
//   anciennes adresses (/blog.html, /api/blog…) → redirection vers FrontOffice/ ou BackOffice/
// =========================================================
require __DIR__ . '/config.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Opener-Policy: same-origin');
if (str_starts_with(origin(), 'https://')) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

// Intégration : dans XAMPP, le blog est dans un sous-dossier (…/blog (article-type)/)
// → on retire ce préfixe pour garder seulement /FrontOffice/…, /BackOffice/…
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$base = blogBase();
if ($base !== '' && str_starts_with($path, $base . '/')) $path = substr($path, strlen($base));
if ($path === '') $path = '/';
$method = $_SERVER['REQUEST_METHOD'];

// 1) Les deux espaces : chacun a son propre fichier index.php (ses pages et ses routes)
if (preg_match('~^/(FrontOffice|BackOffice)(/.*)?$~D', $path, $espace)) {
    if (($espace[2] ?? '') === '') go(blogUrl($espace[1] . '/'));   // « /FrontOffice » → « /FrontOffice/ »
    $path = $espace[2] === '/index.php' ? '/' : $espace[2];
    require __DIR__ . '/' . $espace[1] . '/index.php';
    return;
}

// 2) Anciennes adresses (avant la séparation) : on garde le chemin et les paramètres
$ancienne = in_array($path, ['/', '/index.php', '/index.html', '/blog.html', '/assistant.html'], true)
    || preg_match('~^/(media|api|auth)/~', $path);
if ($ancienne) {
    $espace = preg_match('~^/api/(admin/|users|audit)~', $path) ? 'BackOffice' : 'FrontOffice';
    $parametres = empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING'];
    $cible = $path === '/index.php' ? '/' : $path;
    // 307 = le navigateur renvoie la même requête (méthode et données gardées)
    header('Location: ' . blogUrl($espace . $cible) . $parametres, true, 307);
    return;
}
send(404, ['error'=>'Page introuvable.']);
