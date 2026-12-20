<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Démarrage et durcissement des sessions :
 *  - cookie HttpOnly + SameSite (+ Secure en HTTPS), mode strict, cookies uniquement ;
 *  - expiration par inactivité et durée de vie absolue ;
 *  - liaison de la session au User-Agent (détection de vol de cookie grossier).
 */
final class SessionGuard
{
    public const IDLE_TIMEOUT = 1800;      // 30 minutes d'inactivité
    public const ABSOLUTE_LIFETIME = 28800; // 8 heures maximum
    public static bool $expired = false;

    private static function options(): array
    {
        return [
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => str_starts_with(origin(), 'https://'),
            'gc_maxlifetime' => self::ABSOLUTE_LIFETIME,
        ];
    }

    public static function fingerprint(): string
    {
        return hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    public static function start(): void
    {
        // Intégration : une seule session (TERRAQ) pour tous les modules.
        // L'expiration après 30 min d'inactivité et la détection du vol de session (User-Agent)
        // sont faites par terraqCompte() dans assets/terraq_compte.php.
        terraqDemarrerSession();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => str_starts_with(origin(), 'https://'),
        ]);
    }
}
