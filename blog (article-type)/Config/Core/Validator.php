<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validation côté serveur (Input Validation). Chaque règle renvoie [valeurNettoyée, messageOuNull].
 * Remarque : pas de fonctions mb_* (l'extension mbstring n'est pas chargée par le lanceur) ; on utilise preg_* avec /u.
 */
final class Validator
{
    public static function name(mixed $value): array
    {
        $v = preg_replace('/\s+/u', ' ', clean($value)) ?? '';
        if ($v === '') return [$v, 'Le nom est obligatoire.'];
        if (!preg_match('/^.{2,80}$/usD', $v)) return [$v, 'Le nom doit contenir de 2 à 80 caractères.'];
        if (!preg_match('/^\p{L}[\p{L}\p{M} .\'’-]*$/uD', $v)) {
            return [$v, 'Le nom ne peut contenir que des lettres, espaces, points, apostrophes et tirets.'];
        }
        return [$v, null];
    }

    public static function email(mixed $value): array
    {
        $v = strtolower(clean($value));
        if ($v === '') return [$v, 'L’adresse e-mail est obligatoire.'];
        if (strlen($v) > 254 || !filter_var($v, FILTER_VALIDATE_EMAIL)) return [$v, 'Adresse e-mail invalide.'];
        return [$v, null];
    }

    public static function password(mixed $value, string $email = '', string $name = ''): ?string
    {
        $p = is_string($value) ? $value : '';
        if ($p === '') return 'Le mot de passe est obligatoire.';
        if (str_contains($p, "\0")) return 'Mot de passe invalide.';
        if (strlen($p) > 72) return 'Le mot de passe ne doit pas dépasser 72 octets.';
        if (!preg_match('/^.{10,}$/usD', $p)) return 'Le mot de passe doit contenir au moins 10 caractères.';
        if (!preg_match('/\p{Ll}/u', $p) || !preg_match('/\p{Lu}/u', $p) || !preg_match('/\d/', $p)) {
            return 'Le mot de passe doit contenir une minuscule, une majuscule et un chiffre.';
        }
        $local = strtolower((string)strstr($email, '@', true));
        if (strlen($local) >= 4 && str_contains(strtolower($p), $local)) {
            return 'Le mot de passe ne doit pas contenir votre identifiant e-mail.';
        }
        return null;
    }

    public static function role(mixed $value): array
    {
        $v = clean($value);
        return [$v, array_key_exists($v, Authz::ROLES) ? null : 'Rôle invalide.'];
    }

    public static function phone(mixed $value): array
    {
        $v = clean($value);
        if ($v === '') return [$v, null];
        if (!preg_match('/^[+0-9 ()-]{0,25}$/D', $v) || strlen(preg_replace('/\D/', '', $v)) < 8) {
            return [$v, 'Téléphone invalide (8 chiffres minimum, caractères autorisés : + ( ) - espace).'];
        }
        return [$v, null];
    }

    public static function region(mixed $value): array
    {
        $v = clean($value);
        if (!preg_match('/^.{0,80}$/usD', $v) || preg_match('/[<>]/', $v)) return [$v, 'Région invalide (80 caractères maximum, sans < ni >).'];
        return [$v, null];
    }

    public static function language(mixed $value): array
    {
        $v = clean($value);
        return [$v, in_array($v, ['Français', 'العربية', 'English'], true) ? null : 'Langue invalide.'];
    }

    /** Renvoie 422 avec la liste des erreurs par champ. */
    public static function fail(array $errors): void
    {
        $errors = array_filter($errors);
        if ($errors) send(422, ['error' => (string)reset($errors), 'fields' => $errors]);
    }

    /** Mot de passe temporaire aléatoire respectant la politique (14 caractères). */
    public static function generatePassword(): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789'];
        $chars = [];
        foreach ($sets as $set) $chars[] = $set[random_int(0, strlen($set) - 1)];
        $all = implode('', $sets);
        while (count($chars) < 14) $chars[] = $all[random_int(0, strlen($all) - 1)];
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }
}
