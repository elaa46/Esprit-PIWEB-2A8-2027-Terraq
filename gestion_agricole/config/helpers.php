<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $controller='dashboard', string $action='index', array $params=[]): string
{
    return 'index.php?' . http_build_query(array_merge(['controller'=>$controller, 'action'=>$action], $params));
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function flash(string $message, string $type='success'): void
{
    $_SESSION['flash'] = ['message'=>$message, 'type'=>$type];
}

function takeFlash(): ?array
{
    $value = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $value;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="'.e(csrfToken()).'">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(419);
        exit('Formulaire expiré ou jeton CSRF invalide. Rechargez la page.');
    }
}

/**
 * Intégration : le compte vient du module Utilisateurs (connexion commune).
 * On le relie à la table users de ce module PAR L'E-MAIL (ligne créée au premier passage)
 * pour garder les exploitations liées à leur propriétaire (clé étrangère user_id).
 * Seuls les rôles ADMIN et AGRICULTEUR utilisent ce module.
 */
function lierCompteTerraq(): void
{
    $compte = terraqCompte();
    if ($compte === null || !in_array($compte['role'], ['ADMIN', 'AGRICULTEUR'], true)) {
        unset($_SESSION['user']);
        return;
    }
    $role = $compte['role'] === 'ADMIN' ? 'admin' : 'agriculteur';
    $name = terraqNomComplet();
    $db = Database::getConnection();
    $req = $db->prepare('SELECT id FROM users WHERE email = :email');
    $req->execute(['email' => $compte['email']]);
    $id = $req->fetchColumn();
    if ($id === false) {
        $db->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:n, :e, :p, :r)')->execute([
            'n' => $name, 'e' => $compte['email'],
            'p' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), // inutilisable : la connexion passe par le module Utilisateurs
            'r' => $role,
        ]);
        $id = $db->lastInsertId();
    } else {
        $db->prepare('UPDATE users SET name = :n, role = :r WHERE id = :id')->execute(['n' => $name, 'r' => $role, 'id' => $id]);
    }
    $_SESSION['user'] = ['id' => (int) $id, 'name' => $name, 'email' => $compte['email'], 'role' => $role];
}

function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function isAdmin(): bool
{
    return (currentUser()['role'] ?? '') === 'admin';
}

function requireLogin(): void
{
    terraqExigerRole(['ADMIN', 'AGRICULTEUR']); // intégration : connexion commune + rôle autorisé (sinon page 403)
}

function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        exit('Accès refusé : cette fonctionnalité est réservée à l’administrateur.');
    }
}

function positiveNumber(mixed $value): bool
{
    return is_numeric($value) && is_finite((float)$value) && (float)$value > 0;
}

/** Vérifie qu'un texte est non vide (sauf option contraire) et respecte sa longueur maximale. */
function validText(mixed $value, int $maxLength, bool $allowEmpty = false): bool
{
    if (!is_string($value)) {
        return false;
    }

    $text = trim($value);
    if (!$allowEmpty && $text === '') {
        return false;
    }

    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    return $length <= $maxLength;
}

/** Vérifie qu'une valeur appartient exactement à une liste de choix autorisés. */
function validChoice(mixed $value, array $allowedValues): bool
{
    return is_string($value) && in_array(trim($value), $allowedValues, true);
}

function renderError(string $message, int $status=400): never
{
    http_response_code($status);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur</title><body><h1>Une erreur est survenue</h1><p>'.e($message).'</p><p><a href="'.e(url()).'">Retour</a></p></body></html>';
    exit;
}
