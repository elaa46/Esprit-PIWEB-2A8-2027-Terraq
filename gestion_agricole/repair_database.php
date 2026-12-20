<?php
declare(strict_types=1);

/**
 * Migration sûre de l'ancienne base Gestion Agricole vers le schéma courant.
 * - Réservée à la machine locale et à un administrateur connecté.
 * - Ne supprime aucune table ni aucun enregistrement.
 * - Ajoute exploitation.user_id si absent et rattache les anciennes exploitations
 *   à l'administrateur connecté (à réattribuer ensuite aux agriculteurs si besoin).
 * - Vérifie/crée les deux clés étrangères du module.
 */
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Outil réservé à la machine locale.');
}

require_once __DIR__ . '/config.php';
requireAdmin();

$db = Database::getConnection();
$messages = [];
$error = null;
$success = false;

function repairTableExists(PDO $db, string $table): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table');
    $stmt->execute(['table' => $table]);
    return (int)$stmt->fetchColumn() > 0;
}

function repairColumnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
    $stmt->execute(['table' => $table, 'column' => $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function repairHasForeignKey(PDO $db, string $table, string $column, string $referencedTable): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column AND REFERENCED_TABLE_NAME = :ref_table AND REFERENCED_COLUMN_NAME = :ref_column');
    $stmt->execute([
        'table' => $table,
        'column' => $column,
        'ref_table' => $referencedTable,
        'ref_column' => 'id',
    ]);
    return (int)$stmt->fetchColumn() > 0;
}

function repairHasIndex(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
    $stmt->execute(['table' => $table, 'column' => $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function runRepair(PDO $db, array &$messages): void
{
    foreach (['users', 'exploitation'] as $required) {
        if (!repairTableExists($db, $required)) {
            throw new RuntimeException("La table {$required} est absente. Importez database/gestion_agricole.sql avant la réparation.");
        }
    }

    // Compatibilité avec l'ancien nom de table au pluriel.
    if (!repairTableExists($db, 'parcelle') && repairTableExists($db, 'parcelles')) {
        $db->exec('RENAME TABLE parcelles TO parcelle');
        $messages[] = 'Ancienne table parcelles renommée en parcelle.';
    }
    if (!repairTableExists($db, 'parcelle')) {
        throw new RuntimeException('La table parcelle est absente. Importez database/gestion_agricole.sql avant la réparation.');
    }

    $adminId = $db->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn();
    if ($adminId === false) {
        throw new RuntimeException('Aucun administrateur trouvé. Créez d’abord le premier administrateur via setup.php.');
    }
    $adminId = (int)$adminId;

    // Les clés étrangères exigent InnoDB. Cette conversion conserve les données.
    foreach (['users', 'exploitation', 'parcelle'] as $table) {
        $db->exec("ALTER TABLE `{$table}` ENGINE=InnoDB");
    }
    $messages[] = 'Moteur InnoDB vérifié pour les trois tables.';

    if (!repairColumnExists($db, 'exploitation', 'user_id')) {
        $db->exec('ALTER TABLE exploitation ADD COLUMN user_id INT UNSIGNED NULL AFTER id');
        $messages[] = 'Colonne exploitation.user_id ajoutée.';
    } else {
        $messages[] = 'Colonne exploitation.user_id déjà présente.';
    }

    // Les anciennes exploitations n'avaient pas de propriétaire. On les associe
    // à l'admin existant afin de conserver les enregistrements et leur accès.
    $stmt = $db->prepare('UPDATE exploitation SET user_id = :admin_id WHERE user_id IS NULL');
    $stmt->execute(['admin_id' => $adminId]);
    $messages[] = $stmt->rowCount() . ' ancienne(s) exploitation(s) attribuée(s) à l’administrateur #' . $adminId . '.';

    // Corrige aussi d'éventuelles références devenues orphelines sans supprimer les données.
    $stmt = $db->prepare('UPDATE exploitation e LEFT JOIN users u ON u.id = e.user_id SET e.user_id = :admin_id WHERE u.id IS NULL');
    $stmt->execute(['admin_id' => $adminId]);
    if ($stmt->rowCount() > 0) {
        $messages[] = $stmt->rowCount() . ' référence(s) propriétaire invalide(s) réattribuée(s) à l’administrateur.';
    }

    $db->exec('ALTER TABLE exploitation MODIFY user_id INT UNSIGNED NOT NULL');
    if (!repairHasIndex($db, 'exploitation', 'user_id')) {
        $db->exec('ALTER TABLE exploitation ADD INDEX idx_exploitation_user (user_id)');
        $messages[] = 'Index exploitation.user_id créé.';
    }
    if (!repairHasForeignKey($db, 'exploitation', 'user_id', 'users')) {
        $db->exec('ALTER TABLE exploitation ADD CONSTRAINT fk_exploitation_user_repaired FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT');
        $messages[] = 'Clé étrangère exploitation.user_id → users.id créée.';
    } else {
        $messages[] = 'Clé étrangère exploitation → users déjà présente.';
    }

    // Vérifier les parcelles orphelines avant de créer la seconde relation.
    $orphanStmt = $db->query('SELECT COUNT(*) FROM parcelle p LEFT JOIN exploitation e ON e.id = p.exploitation_id WHERE e.id IS NULL');
    $orphans = (int)$orphanStmt->fetchColumn();
    if ($orphans > 0) {
        throw new RuntimeException("{$orphans} parcelle(s) référence(nt) une exploitation inexistante. Aucune parcelle n’a été supprimée. Corrigez ces références avant de créer la clé étrangère parcelle.exploitation_id.");
    }
    if (!repairHasIndex($db, 'parcelle', 'exploitation_id')) {
        $db->exec('ALTER TABLE parcelle ADD INDEX idx_parcelle_exploitation (exploitation_id)');
        $messages[] = 'Index parcelle.exploitation_id créé.';
    }
    if (!repairHasForeignKey($db, 'parcelle', 'exploitation_id', 'exploitation')) {
        $db->exec('ALTER TABLE parcelle ADD CONSTRAINT fk_parcelle_exploitation_repaired FOREIGN KEY (exploitation_id) REFERENCES exploitation(id) ON UPDATE CASCADE ON DELETE RESTRICT');
        $messages[] = 'Clé étrangère parcelle.exploitation_id → exploitation.id créée.';
    } else {
        $messages[] = 'Clé étrangère parcelle → exploitation déjà présente.';
    }

    $nullOwners = (int)$db->query('SELECT COUNT(*) FROM exploitation WHERE user_id IS NULL')->fetchColumn();
    if ($nullOwners > 0) {
        throw new RuntimeException('Certaines exploitations n’ont toujours pas de propriétaire.');
    }
    $messages[] = 'Migration terminée sans supprimer les utilisateurs, exploitations ou parcelles.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    try {
        runRepair($db, $messages);
        $success = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
        error_log('[Gestion Agricole repair] ' . $e->getMessage());
    }
}

$checks = [
    'Table users' => repairTableExists($db, 'users'),
    'Table exploitation' => repairTableExists($db, 'exploitation'),
    'Table parcelle' => repairTableExists($db, 'parcelle'),
    'Colonne exploitation.user_id' => repairTableExists($db, 'exploitation') && repairColumnExists($db, 'exploitation', 'user_id'),
    'Clé exploitation → users' => repairTableExists($db, 'exploitation') && repairHasForeignKey($db, 'exploitation', 'user_id', 'users'),
    'Clé parcelle → exploitation' => repairTableExists($db, 'parcelle') && repairHasForeignKey($db, 'parcelle', 'exploitation_id', 'exploitation'),
];
$allOk = !in_array(false, $checks, true);
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Réparation de la base - Gestion Agricole</title>
<link rel="stylesheet" href="FrontOffice/views/assets/css/app.css">
</head>
<body class="setup-page">
<main class="auth-card wide-card">
    <h1>Réparation de la base de données</h1>
    <p>Outil local réservé à l’administrateur. Il met à niveau la structure actuelle sans supprimer les enregistrements existants.</p>
    <?php if ($error !== null): ?><div class="alert error"><strong>Réparation non terminée :</strong><br><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success"><strong>Réparation terminée.</strong> Rechargez la vérification ci-dessous.</div><?php endif; ?>
    <?php if ($messages): ?><section class="panel"><h2>Opérations effectuées</h2><ul><?php foreach ($messages as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
    <h2>État actuel</h2>
    <ul class="check-list">
        <?php foreach ($checks as $label => $ok): ?><li><span><?= e($label) ?></span><strong class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'OK' : 'À corriger' ?></strong></li><?php endforeach; ?>
    </ul>
    <?php if (!$allOk): ?>
    <form method="post">
        <?= csrfField() ?>
        <p><strong>La migration conserve les données actuelles.</strong> Les anciennes exploitations sans propriétaire seront rattachées au premier administrateur existant. Vous pourrez ensuite les réattribuer à un compte agriculteur depuis le Back Office.</p>
        <button class="btn btn-primary btn-block" type="submit">Réparer automatiquement la base</button>
    </form>
    <?php else: ?>
    <div class="alert success">La structure de la base est conforme aux relations attendues.</div>
    <?php endif; ?>
    <div class="form-actions">
        <a class="btn btn-outline" href="check_installation.php">Vérifier l’installation</a>
        <a class="btn btn-primary" href="index.php">Retour à l’application</a>
    </div>
</main>
</body>
</html>
