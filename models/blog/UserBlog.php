<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Authz;

/** Modèle Utilisateur : tout l'accès aux données de la table `utilisateurs` passe par ici. */
final class UserBlog
{
    public static function find(int $id): ?array
    {
        return userById($id);
    }

    public static function findLocalByEmail(string $email): ?array
    {
        return query('SELECT id,mot_de_passe,actif,version_session,doit_changer_mdp FROM utilisateurs WHERE identite=?',
            ['local:' . $email])->fetch() ?: null;
    }

    public static function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $row = query('SELECT id FROM utilisateurs WHERE identite=?', ['local:' . $email])->fetch();
        return $row !== false && (int)$row['id'] !== $exceptId;
    }

    /** Liste paginée avec recherche (nom/e-mail), filtre de rôle et de statut. */
    public static function search(string $q, string $role, ?bool $active, int $page, int $per): array
    {
        $where = [];
        $args = [];
        if ($q !== '') {
            $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(nom LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
            array_push($args, $like, $like);
        }
        if ($role !== '' && array_key_exists($role, Authz::ROLES)) {
            $where[] = 'role=?';
            $args[] = $role;
        }
        if ($active !== null) {
            $where[] = 'actif=?';
            $args[] = (int)$active;
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int)query('SELECT COUNT(*) FROM utilisateurs' . $clause, $args)->fetchColumn();
        $offset = max(0, ($page - 1) * $per);
        $items = query('SELECT ' . USER_FIELDS . ' FROM utilisateurs' . $clause
            . ' ORDER BY id DESC LIMIT ' . (int)$per . ' OFFSET ' . (int)$offset, $args)->fetchAll();
        return ['items' => $items, 'total' => $total];
    }

    public static function createLocal(string $name, string $email, string $password, string $role, bool $mustChange): ?int
    {
        $created = query("INSERT IGNORE INTO utilisateurs(identite,nom,email,mot_de_passe,fournisseur,role,doit_changer_mdp)
            VALUES (?,?,?,?,'local',?,?) ",
            ['local:' . $email, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role, (int)$mustChange])->rowCount();
        return $created ? (int)db()->lastInsertId() : null;
    }

    /** Mise à jour des colonnes autorisées ; $revokeSessions invalide toutes les sessions ouvertes. */
    public static function update(int $id, array $columns, bool $revokeSessions): void
    {
        $allowed = ['nom', 'email', 'identite', 'role', 'actif'];
        $sets = [];
        $args = [];
        foreach ($columns as $column => $value) {
            if (!in_array($column, $allowed, true)) throw new \InvalidArgumentException('Colonne interdite.');
            $sets[] = $column . '=?';
            $args[] = $value;
        }
        if ($revokeSessions) $sets[] = 'version_session=version_session+1';
        if (!$sets) return;
        $args[] = $id;
        query('UPDATE utilisateurs SET ' . implode(',', $sets) . ' WHERE id=?', $args);
    }

    /** Définit un nouveau mot de passe et révoque les sessions existantes. */
    public static function setPassword(int $id, string $password, bool $mustChange): int
    {
        query('UPDATE utilisateurs SET mot_de_passe=?, doit_changer_mdp=?, version_session=version_session+1 WHERE id=?',
            [password_hash($password, PASSWORD_DEFAULT), (int)$mustChange, $id]);
        return (int)query('SELECT version_session FROM utilisateurs WHERE id=?', [$id])->fetchColumn();
    }

    public static function passwordHash(int $id): ?string
    {
        $hash = query('SELECT mot_de_passe FROM utilisateurs WHERE id=?', [$id])->fetchColumn();
        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    public static function rehash(int $id, string $password): void
    {
        query('UPDATE utilisateurs SET mot_de_passe=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function touchLogin(int $id): void
    {
        query('UPDATE utilisateurs SET derniere_connexion=CURRENT_TIMESTAMP WHERE id=?', [$id]);
    }

    public static function countActiveAdmins(): int
    {
        return (int)query("SELECT COUNT(*) FROM utilisateurs WHERE role='administrateur' AND actif=1")->fetchColumn();
    }

    /** Suppression définitive du compte et de toutes ses données (transaction). */
    public static function delete(int $id): void
    {
        db()->beginTransaction();
        try {
            query('DELETE FROM demandes_ia WHERE utilisateur_id=?', [$id]);
            query('DELETE FROM exploitations WHERE utilisateur_id=?', [$id]); // cascade : parcelles, relevés, plans, actions
            query('DELETE FROM utilisateurs WHERE id=?', [$id]);              // cascade : profil
            db()->commit();
        } catch (\Throwable $error) {
            db()->rollBack();
            throw $error;
        }
    }

    public static function dataSummary(int $id): array
    {
        return [
            'farms' => (int)query('SELECT COUNT(*) FROM exploitations WHERE utilisateur_id=?', [$id])->fetchColumn(),
            'requests' => (int)query('SELECT COUNT(*) FROM demandes_ia WHERE utilisateur_id=?', [$id])->fetchColumn(),
        ];
    }
}
