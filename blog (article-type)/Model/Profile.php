<?php
declare(strict_types=1);

namespace App\Models;

/** Modèle Profil (téléphone, région, langue) lié à un utilisateur. */
final class Profile
{
    public static function find(int $userId): array
    {
        return profile($userId);
    }

    public static function save(int $userId, string $name, string $phone, string $region, string $language): void
    {
        db()->beginTransaction();
        try {
            query('UPDATE utilisateurs SET nom=? WHERE id=?', [$name, $userId]);
            query('INSERT INTO profils(utilisateur_id,telephone,region,langue) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE telephone=VALUES(telephone),region=VALUES(region),langue=VALUES(langue)',
                [$userId, $phone, $region, $language]);
            db()->commit();
        } catch (\Throwable $error) {
            db()->rollBack();
            throw $error;
        }
    }
}
