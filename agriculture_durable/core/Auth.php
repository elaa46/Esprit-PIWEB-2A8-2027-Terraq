<?php
/** Gestion simple de la session utilisateur */
class Auth
{
    public static function check(): bool   { return isset($_SESSION['user']); }
    public static function user(): ?array  { return $_SESSION['user'] ?? null; }

    public static function login(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'nom' => $u['nom'], 'email' => $u['email']];
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }
}
