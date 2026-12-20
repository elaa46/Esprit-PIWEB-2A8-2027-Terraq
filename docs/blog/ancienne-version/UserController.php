<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Audit, Authz, Validator};
use App\Models\User;

/** CRUD complet des utilisateurs (permission `users.manage`, vérifiée par le routeur). */
final class UserController
{
    private const PER_PAGE = 10;

    private static function target(array $c): array
    {
        $target = User::find((int)($c['params']['id'] ?? 0));
        if (!$target) send(404, ['error' => 'Utilisateur introuvable.']);
        return $target;
    }

    private static function actor(array $c): string
    {
        return (string)$c['user']['email'];
    }

    /** READ (liste) : recherche, filtres, pagination. */
    public static function index(array $c): void
    {
        $q = $c['query'];
        $page = max(1, (int)filter_var($q['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
        $search = substr(clean($q['q'] ?? ''), 0, 80);
        $role = clean($q['role'] ?? '');
        $active = match (clean($q['active'] ?? '')) { '1' => true, '0' => false, default => null };
        $result = User::search($search, $role, $active, $page, self::PER_PAGE);
        send(200, $result + ['page' => $page, 'per' => self::PER_PAGE, 'roles' => Authz::roleList()]);
    }

    /** READ (détail). */
    public static function show(array $c): void
    {
        $target = self::target($c);
        send(200, ['user' => Authz::decorate($target), 'profile' => \profile((int)$target['id']), 'data' => User::dataSummary((int)$target['id'])]);
    }

    /** CREATE. Sans mot de passe fourni, un mot de passe temporaire est généré (affiché une seule fois). */
    public static function store(array $c): void
    {
        $d = $c['data'];
        [$name, $nameError] = Validator::name($d['name'] ?? null);
        [$email, $emailError] = Validator::email($d['email'] ?? null);
        [$role, $roleError] = Validator::role($d['role'] ?? null);
        $given = is_string($d['password'] ?? null) ? $d['password'] : '';
        $generated = $given === '';
        $password = $generated ? Validator::generatePassword() : $given;
        $errors = ['name' => $nameError, 'email' => $emailError, 'role' => $roleError];
        if (!$generated) $errors['password'] = Validator::password($password, $email, $name);
        if (!$emailError && User::emailTaken($email)) $errors['email'] = 'Cette adresse est déjà utilisée.';
        Validator::fail($errors);

        $id = User::createLocal($name, $email, $password, $role, true); // changement de mot de passe obligatoire à la 1re connexion
        if ($id === null) send(409, ['error' => 'Cette adresse est déjà utilisée.', 'fields' => ['email' => 'Adresse déjà utilisée.']]);
        Audit::log('user_create', "id=$id rôle=$role", (int)$c['user']['id'], self::actor($c));
        send(201, ['user' => Authz::decorate(User::find($id))] + ($generated ? ['temporary_password' => $password] : []));
    }

    /** UPDATE : nom, e-mail (comptes locaux), rôle, activation. */
    public static function update(array $c): void
    {
        $target = self::target($c);
        $id = (int)$target['id'];
        $self = $id === (int)$c['user']['id'];
        $d = $c['data'];
        [$name, $nameError] = Validator::name($d['name'] ?? null);
        [$role, $roleError] = Validator::role($d['role'] ?? $target['role']);
        $active = $d['active'] ?? null;
        $errors = ['name' => $nameError, 'role' => $roleError];
        if (!is_bool($active)) $errors['active'] = 'État du compte invalide.';

        $email = (string)$target['email'];
        if (isset($d['email']) && strtolower(clean($d['email'])) !== $email) {
            if ($target['provider'] !== 'local') {
                $errors['email'] = 'L’adresse d’un compte Google/Microsoft ne peut pas être modifiée.';
            } else {
                [$email, $emailError] = Validator::email($d['email']);
                $errors['email'] = $emailError ?? (User::emailTaken($email, $id) ? 'Cette adresse est déjà utilisée.' : null);
            }
        }
        Validator::fail($errors);

        if ($self && ($role !== $target['role'] || !$active)) {
            send(409, ['error' => 'Vous ne pouvez pas modifier votre propre rôle ni désactiver votre propre compte.']);
        }
        $wasAdmin = $target['role'] === 'administrateur' && (int)$target['active'] === 1;
        if ($wasAdmin && ($role !== 'administrateur' || !$active) && User::countActiveAdmins() <= 1) {
            send(409, ['error' => 'Il doit rester au moins un administrateur actif.']);
        }

        $columns = ['nom' => $name, 'role' => $role, 'actif' => (int)$active];
        $emailChanged = $email !== $target['email'];
        if ($emailChanged) { $columns['email'] = $email; $columns['identite'] = 'local:' . $email; }
        $roleChanged = $role !== $target['role'];
        $deactivated = !$active && (int)$target['active'] === 1;
        User::update($id, $columns, $roleChanged || $deactivated || $emailChanged);

        $actor = self::actor($c);
        $by = (int)$c['user']['id'];
        Audit::log('user_update', "id=$id", $by, $actor);
        if ($roleChanged) Audit::log('user_role_change', "id=$id {$target['role']} → $role", $by, $actor);
        if ($deactivated) Audit::log('user_deactivate', "id=$id", $by, $actor);
        if ($active && (int)$target['active'] === 0) Audit::log('user_activate', "id=$id", $by, $actor);
        send(200, ['user' => Authz::decorate(User::find($id))]);
    }

    /** Réinitialisation du mot de passe par un administrateur (mot de passe temporaire). */
    public static function resetPassword(array $c): void
    {
        $target = self::target($c);
        $id = (int)$target['id'];
        if ($id === (int)$c['user']['id']) send(409, ['error' => 'Utilisez « Changer mon mot de passe » pour votre propre compte.']);
        if ($target['provider'] !== 'local') send(400, ['error' => 'Ce compte utilise Google ou Microsoft : pas de mot de passe local.']);
        $password = Validator::generatePassword();
        User::setPassword($id, $password, true);
        Audit::log('user_password_reset', "id=$id", (int)$c['user']['id'], self::actor($c));
        send(200, ['temporary_password' => $password]);
    }

    /** DELETE : suppression définitive du compte et de ses données. */
    public static function destroy(array $c): void
    {
        $target = self::target($c);
        $id = (int)$target['id'];
        if ($id === (int)$c['user']['id']) send(409, ['error' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        if ($target['role'] === 'administrateur' && (int)$target['active'] === 1 && User::countActiveAdmins() <= 1) {
            send(409, ['error' => 'Il doit rester au moins un administrateur actif.']);
        }
        $summary = User::dataSummary($id);
        User::delete($id);
        Audit::log('user_delete', "id=$id {$target['email']} (exploitations: {$summary['farms']})", (int)$c['user']['id'], self::actor($c));
        send(200, ['ok' => true]);
    }

    /** Journal de sécurité (permission `users.audit`). */
    public static function audit(array $c): void
    {
        $page = max(1, (int)filter_var($c['query']['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
        send(200, Audit::page($page, 15) + ['page' => $page, 'per' => 15]);
    }
}
