<?php
declare(strict_types=1);

const USER_FIELDS = 'id, nom AS name, email, fournisseur AS provider, role, actif AS active, doit_changer_mdp AS must_change_password, derniere_connexion AS last_login';

// Chargement automatique des classes App\Core, App\Models, App\Controllers (dossier app/).
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $relative = substr($class, 4);
    $parts = explode('\\', $relative);
    $group = array_shift($parts);
    $folder = match ($group) {
        'Models' => 'Model',
        'Controllers' => 'Controller',
        'Core' => 'Config/Core',
        default => null,
    };
    if ($folder === null) return;
    $file = dirname(__DIR__) . '/' . $folder . '/' . implode('/', $parts) . '.php';
    if (is_file($file)) require $file;
});

function setting(string $key, string $fallback = ''): string {
    static $local;
    $file = __DIR__ . '/config.ini';
    $local ??= is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
    return trim((string)(getenv($key) ?: ($local[$key] ?? $fallback)));
}

function db(): PDO {
    static $db = null;
    if ($db === null) {
        $host = setting('DB_HOST', '127.0.0.1');
        $port = setting('DB_PORT', '3306');
        $name = setting('DB_NAME', 'terraq');
        $user = setting('DB_USER', 'root');
        $password = setting('DB_PASSWORD', '');
        // La base doit être importée une fois depuis schema.sql dans phpMyAdmin.
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        $db = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $db;
}

function query(string $sql, array $params = []): PDOStatement {
    $query = db()->prepare($sql);
    $query->execute($params);
    return $query;
}

function origin(): string {
    return rtrim(setting('APP_ORIGIN', 'http://127.0.0.1:3081'), '/');
}

function clean(mixed $value): string {
    return is_string($value) ? trim($value) : '';
}

function urlToken(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function userById(int $id): ?array {
    return query('SELECT ' . USER_FIELDS . ' FROM utilisateurs WHERE id=?', [$id])->fetch() ?: null;
}

function currentUser(): ?array {
    if (!isset($_SESSION['uid'], $_SESSION['version'])) return null;
    return query('SELECT ' . USER_FIELDS . ' FROM utilisateurs WHERE id=? AND version_session=? AND actif=1',
        [$_SESSION['uid'], $_SESSION['version']])->fetch() ?: null;
}

function profile(int $id): array {
    return query('SELECT telephone,region,langue FROM profils WHERE utilisateur_id=?', [$id])->fetch()
        ?: ['telephone'=>'', 'region'=>'', 'langue'=>'Français'];
}

function signIn(array $row, bool $newLogin = true): void {
    session_regenerate_id(true); // anti fixation de session
    $_SESSION = [
        'uid' => (int)$row['id'], 'version' => (int)$row['version_session'],
        'born' => time(), 'last' => time(), 'ua' => \App\Core\SessionGuard::fingerprint(),
    ];
    \App\Core\Csrf::rotate();
    if ($newLogin) {
        \App\Models\User::touchLogin((int)$row['id']);
        \App\Core\Audit::log('login_success', '', (int)$row['id'], (string)(userById((int)$row['id'])['email'] ?? ''));
    }
}

function send(int $code, array $data): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (session_status() === PHP_SESSION_ACTIVE) header('X-CSRF-Token: ' . \App\Core\Csrf::token());
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

function go(string $location): never {
    header('Cache-Control: no-store');
    header('Location: ' . $location, true, 303);
    exit;
}

function readBody(int $limit): array {
    if (($_SERVER['HTTP_ORIGIN'] ?? '') !== origin() ||
        !preg_match('~^application/json(?:;|$)~i', $_SERVER['CONTENT_TYPE'] ?? '')) {
        send(403, ['error' => 'Origine de la requête refusée.']);
    }
    if (!\App\Core\Csrf::valid()) {
        send(403, ['error' => 'Session de formulaire expirée. Rechargez la page puis réessayez.', 'code' => 'csrf']);
    }
    $raw = file_get_contents('php://input', false, null, 0, $limit + 1);
    if (strlen($raw) > $limit) send(413, ['error' => 'Requête trop volumineuse.']);
    try {
        $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        send(400, ['error' => 'Requête JSON invalide.']);
    }
    if (!is_array($data)) send(400, ['error' => 'Données invalides.']);
    return $data;
}

function requestJson(string $url, array $headers, ?string $body = null, int $timeout = 10): array {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => $timeout, CURLOPT_HTTPHEADER => $headers
    ]);
    $ca = dirname(__DIR__) . '/Config/cacert.pem';
    if (is_file($ca)) curl_setopt($curl, CURLOPT_CAINFO, $ca);
    if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    $result = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    unset($curl);
    if ($result === false || $status < 200 || $status >= 300) throw new RuntimeException('Prestataire indisponible.');
    $data = json_decode($result, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($data)) throw new RuntimeException('Réponse du prestataire invalide.');
    return $data;
}
