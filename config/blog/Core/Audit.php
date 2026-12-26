<?php
declare(strict_types=1);

namespace App\Core;

/** Journal de sécurité : connexions, échecs, changements de rôle, suppressions, accès refusés… */
final class Audit
{
    public static function log(string $action, string $details = '', ?int $userId = null, string $actor = ''): void
    {
        try {
            query('INSERT INTO journal_securite(utilisateur_id,acteur,action,details,ip) VALUES (?,?,?,?,?)', [
                $userId, substr($actor, 0, 254), substr($action, 0, 60), substr($details, 0, 400),
                substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ]);
        } catch (\Throwable) {
            // Le journal ne doit jamais empêcher le service de répondre.
        }
    }

    public static function page(int $page, int $per): array
    {
        $total = (int)query('SELECT COUNT(*) FROM journal_securite')->fetchColumn();
        $offset = max(0, ($page - 1) * $per);
        $items = query('SELECT id,utilisateur_id,acteur,action,details,ip,cree_le FROM journal_securite ORDER BY id DESC LIMIT '
            . (int)$per . ' OFFSET ' . (int)$offset)->fetchAll();
        return ['items' => $items, 'total' => $total];
    }
}
