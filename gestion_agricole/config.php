<?php
declare(strict_types=1);

// Intégration : une seule session (TERRAQ) et un seul compte pour tous les modules TERRAQ.
// Les réglages de sécurité (HttpOnly, SameSite, mode strict, 30 min d'inactivité) sont dans assets/terraq_compte.php
require_once __DIR__ . '/../assets/terraq_compte.php';
terraqDemarrerSession();
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/routeur.php';
lierCompteTerraq();

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}
