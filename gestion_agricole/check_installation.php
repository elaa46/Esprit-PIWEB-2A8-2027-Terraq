<?php
declare(strict_types=1);

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Cet outil de vérification est réservé à la machine locale.');
}

require_once __DIR__ . '/config.php';
$checks = [];
$error = null;
$adminExists = false;
try {
    $db = Database::getConnection();
    $checks['Connexion PDO à gestion_agricole'] = true;
    $tables = array_column($db->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(), 'TABLE_NAME');
    foreach (['users', 'exploitation', 'parcelle'] as $table) {
        $checks["Table {$table}"] = in_array($table, $tables, true);
    }
    $requiredColumns = [
        'users' => ['id', 'name', 'email', 'password_hash', 'role'],
        'exploitation' => ['id', 'user_id', 'nom', 'localisation', 'surface_totale'],
        'parcelle' => ['id', 'exploitation_id', 'nom', 'culture', 'surface', 'perimetre', 'type_sol'],
    ];
    foreach ($requiredColumns as $table => $columns) {
        if (!in_array($table, $tables, true)) {
            foreach ($columns as $column) $checks["Colonne {$table}.{$column}"] = false;
            continue;
        }
        $stmt = $db->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table');
        $stmt->execute(['table' => $table]);
        $actual = array_column($stmt->fetchAll(), 'COLUMN_NAME');
        foreach ($columns as $column) $checks["Colonne {$table}.{$column}"] = in_array($column, $actual, true);
    }
    $foreignKeys = [
        ['table' => 'exploitation', 'column' => 'user_id', 'ref_table' => 'users'],
        ['table' => 'parcelle', 'column' => 'exploitation_id', 'ref_table' => 'exploitation'],
    ];
    foreach ($foreignKeys as $fk) {
        $stmt = $db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column AND REFERENCED_TABLE_NAME = :ref_table AND REFERENCED_COLUMN_NAME = :ref_column');
        $stmt->execute(['table' => $fk['table'], 'column' => $fk['column'], 'ref_table' => $fk['ref_table'], 'ref_column' => 'id']);
        $checks["Clé étrangère {$fk['table']}.{$fk['column']} → {$fk['ref_table']}.id"] = (int)$stmt->fetchColumn() > 0;
    }
    $adminExists = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0;
    $checks['Au moins un compte administrateur'] = $adminExists;
} catch (Throwable $e) {
    $error = $e->getMessage();
}
$allOk = $error === null && !in_array(false, $checks, true);
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vérification installation - Gestion Agricole</title><link rel="stylesheet" href="FrontOffice/views/assets/css/app.css"></head>
<body class="setup-page"><main class="auth-card wide-card"><h1>Vérification de l'installation</h1>
<p>Cette page contrôle la connexion MySQL, les tables, les colonnes et les relations.</p>
<?php if ($error !== null): ?><div class="alert error"><strong>Erreur :</strong><br><?= e($error) ?></div><?php endif; ?>
<ul class="check-list">
<?php foreach ($checks as $label => $ok): ?><li><span><?= e($label) ?></span><strong class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'OK' : 'MANQUANT' ?></strong></li><?php endforeach; ?>
</ul>
<?php if ($allOk): ?><div class="alert success">La base de données est conforme. Vous pouvez utiliser l'application.</div><a class="btn btn-primary btn-block" href="index.php">Ouvrir l'application</a>
<?php else: ?><div class="alert warning">Certaines colonnes ou relations manquent. Connectez-vous avec un compte administrateur, puis ouvrez repair_database.php pour effectuer une migration qui conserve les données.</div><a class="btn btn-primary btn-block" href="repair_database.php">Réparer la base de données</a><?php endif; ?>
</main></body></html>
