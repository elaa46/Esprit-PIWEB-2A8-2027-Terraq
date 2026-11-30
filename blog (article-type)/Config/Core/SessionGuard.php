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
        session_name('TERRAQPHP');
        session_start(self::options());
        if (!isset($_SESSION['uid'])) return;

        $now = time();
        $idle = $now - (int)($_SESSION['last'] ?? 0) > self::IDLE_TIMEOUT;
        $old = $now - (int)($_SESSION['born'] ?? 0) > self::ABSOLUTE_LIFETIME;
        $stolen = !hash_equals((string)($_SESSION['ua'] ?? ''), self::fingerprint());
        if ($idle || $old || $stolen) {
            self::$expired = $idle || $old;
            Audit::log($stolen ? 'session_rejected' : 'session_expired', '', (int)$_SESSION['uid']);
            self::destroy();
            session_start(self::options());
            return;
        }
        $_SESSION['last'] = $now;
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
