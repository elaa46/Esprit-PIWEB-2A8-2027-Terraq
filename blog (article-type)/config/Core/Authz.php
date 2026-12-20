<?php
declare(strict_types=1);

namespace App\Core;

/** Contrôle d'accès par rôle (RBAC) : une seule matrice rôle → permissions, utilisée partout. */
final class Authz
{
    public const ROLES = [
        'agriculteur'    => 'Agriculteur',
        'conseiller'     => 'Conseiller agricole',
        'administrateur' => 'Administrateur',
    ];

    public const PERMISSIONS = [
        'agriculteur'    => [],
        'conseiller'     => ['contents.manage', 'oversight.view'],
        'administrateur' => ['users.manage', 'users.audit', 'contents.manage', 'oversight.view'],
    ];

    public static function permissions(string $role): array
    {
        return self::PERMISSIONS[$role] ?? [];
    }

    public static function can(?array $user, string $permission): bool
    {
        return $user !== null && in_array($permission, self::permissions((string)($user['role'] ?? '')), true);
    }

    public static function roleList(): array
    {
        $list = [];
        foreach (self::ROLES as $value => $label) {
            $list[] = ['value' => $value, 'label' => $label, 'permissions' => self::permissions($value)];
        }
        return $list;
    }

    /** Ajoute les permissions au tableau utilisateur envoyé au navigateur. */
    public static function decorate(?array $user): ?array
    {
        if ($user === null) return null;
        $user['permissions'] = self::permissions((string)$user['role']);
        $user['must_change_password'] = (bool)($user['must_change_password'] ?? false);
        return $user;
    }
}
