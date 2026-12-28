<?php
/**
 * Auth : le compte connecté + la protection CSRF.
 * Intégration : le compte vient du module Utilisateurs (connexion commune à tout TERRAQ,
 * voir config/terraq_compte.php). Ce module n'a plus sa propre table « utilisateur ».
 *   - FrontOffice : rôles ADMIN, AGRICULTEUR, CONSEILLER
 *   - BackOffice  : rôle ADMIN seulement
 */
class Auth
{
    public const ROLES_FRONT = ['ADMIN', 'AGRICULTEUR', 'CONSEILLER'];
    public const ROLES_BACK  = ['ADMIN'];

    public static function check(): bool { return terraqCompte() !== null; }

    /** ['id', 'nom', 'email', 'role'] du compte connecté, ou null */
    public static function user(): ?array
    {
        $c = terraqCompte();
        return $c ? ['id' => $c['id'], 'nom' => terraqNomComplet(), 'email' => $c['email'], 'role' => $c['role']] : null;
    }

    public static function isAdmin(): bool { return terraqARole(self::ROLES_BACK); }

    /**
     * Règle métier : un agriculteur ne gère que SES exploitations (reliées par son e-mail).
     * null = pas de limite (l'administrateur et le conseiller voient toutes les exploitations).
     */
    public static function emailLimite(): ?string
    {
        return terraqARole(['AGRICULTEUR']) ? terraqCompte()['email'] : null;
    }

    /** Contrôle d'accès vérifié à CHAQUE page (pas seulement à la connexion) */
    public static function requireArea(string $area): void
    {
        terraqExigerRole($area === 'back' ? self::ROLES_BACK : self::ROLES_FRONT);
    }

    // ---------- Protection CSRF (atelier Sécurité) ----------
    // Un jeton secret est gardé en session et ajouté à chaque formulaire POST.

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // 64 caractères impossibles à deviner
        }
        return $_SESSION['csrf_token'];
    }

    /** Champ caché à mettre dans chaque <form method="post"> */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(): bool
    {
        $t = $_POST['csrf_token'] ?? '';
        return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
    }
}
