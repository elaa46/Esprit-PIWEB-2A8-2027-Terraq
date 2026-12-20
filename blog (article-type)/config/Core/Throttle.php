<?php
declare(strict_types=1);

namespace App\Core;

/** Limitation des tentatives (anti force brute) : fenêtre glissante de 15 minutes stockée en base. */
final class Throttle
{
    public const WINDOW = 900;

    public static function count(string $key): int
    {
        query('DELETE FROM tentatives_connexion WHERE cree_le < ?', [time() - self::WINDOW]);
        return (int)query('SELECT COUNT(*) FROM tentatives_connexion WHERE cle=? AND cree_le>=?',
            [$key, time() - self::WINDOW])->fetchColumn();
    }

    public static function tooMany(string $key, int $limit): bool
    {
        return self::count($key) >= $limit;
    }

    public static function hit(string $key): void
    {
        query('INSERT INTO tentatives_connexion(cle,cree_le) VALUES (?,?)', [$key, time()]);
    }

    public static function clear(string $key): void
    {
        query('DELETE FROM tentatives_connexion WHERE cle=?', [$key]);
    }

    /** Secondes avant que la plus ancienne tentative sorte de la fenêtre. */
    public static function retryAfter(string $key): int
    {
        $oldest = (int)query('SELECT MIN(cree_le) FROM tentatives_connexion WHERE cle=?', [$key])->fetchColumn();
        return max(1, $oldest + self::WINDOW - time());
    }

    public static function block(string $key): never
    {
        $wait = self::retryAfter($key);
        header('Retry-After: ' . $wait);
        send(429, ['error' => 'Trop de tentatives. Réessayez dans ' . (int)ceil($wait / 60) . ' minute(s).']);
    }
}
