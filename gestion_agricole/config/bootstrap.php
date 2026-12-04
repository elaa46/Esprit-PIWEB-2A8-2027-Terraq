<?php
declare(strict_types=1);

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('TERRAQ_EXPLOITATIONS'); // intégration : cookie propre à ce module (évite le mélange des sessions)
    session_start();
}
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

// Expiration après 30 minutes d'inactivité.
if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Votre session a expiré après 30 minutes d’inactivité. Reconnectez-vous.', 'warning');
}
$_SESSION['last_activity'] = time();

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}
