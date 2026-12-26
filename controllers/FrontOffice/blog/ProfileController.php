<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Audit, Authz, Validator};
use App\Models\{Profile, UserBlog};

/** Consultation et modification du profil de l'utilisateur connecté. */
final class ProfileController
{
    public static function update(array $c): void
    {
        $user = $c['user'];
        $d = $c['data'];
        $previous = Profile::find((int)$user['id']);
        [$name, $nameError] = Validator::name($d['name'] ?? null);
        [$phone, $phoneError] = Validator::phone($d['telephone'] ?? $previous['telephone']);
        [$region, $regionError] = Validator::region($d['region'] ?? $previous['region']);
        [$language, $languageError] = Validator::language($d['langue'] ?? $previous['langue']);
        Validator::fail(['name' => $nameError, 'telephone' => $phoneError, 'region' => $regionError, 'langue' => $languageError]);

        Profile::save((int)$user['id'], $name, $phone, $region, $language);
        Audit::log('profile_update', '', (int)$user['id'], (string)$user['email']);
        send(200, ['user' => Authz::decorate(UserBlog::find((int)$user['id'])), 'profile' => Profile::find((int)$user['id'])]);
    }
}
