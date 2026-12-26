<?php
declare(strict_types=1);

const USER_FIELDS = 'id, nom AS name, email, fournisseur AS provider, role, actif AS active, doit_changer_mdp AS must_change_password, derniere_connexion AS last_login';

// Chargement automatique des classes : App\Models → models/blog/, App\Controllers → controllers/.../blog/, App\Core → config/blog/Core/
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    [, $groupe, $nom] = explode('\\', $class, 3);
    $racine = dirname(__DIR__, 2);
    $dossiers = match ($groupe) {
        'Models' => ['models/blog'],
        'Controllers' => ['controllers/FrontOffice/blog', 'controllers/BackOffice/blog'],
        'Core' => ['config/blog/Core'],
        default => [],
    };
    foreach ($dossiers as $dossier) {
        $fichier = $racine . '/' . $dossier . '/' . $nom . '.php';
        if (is_file($fichier)) { require $fichier; return; }
    }
});

function setting(string $key, string $fallback = ''): string {
    static $local;
    $file = __DIR__ . '/config.ini';
    $local ??= is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
    return trim((string)(getenv($key) ?: ($local[$key] ?? $fallback)));
}

// Connexion PDO : la connexion unique du projet (config/config.php), ouverte sur la base du blog
function db(): PDO {
    return config::getConnexion();
}

function query(string $sql, array $params = []): PDOStatement {
    $query = db()->prepare($sql);
    $query->execute($params);
    return $query;
}

// Adresse du site (ex : http://localhost), comparée à l'en-tête Origin de chaque envoi
function origin(): string {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1');
}

// Adresse d'une page du FrontOffice du blog : blogUrl('index.php?page=espace#compte')
function blogUrl(string $chemin): string {
    return FO_URL . $chemin;
}

// Erreur imprévue : le détail va dans le journal du serveur, jamais à l'écran
function erreurServeur(Throwable $error): never {
    error_log('TERRAQ: ' . $error::class . ' ' . $error->getMessage() . ' @ ' . basename($error->getFile()) . ':' . $error->getLine());
    send(500, ['error'=>'Service temporairement indisponible.']);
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

/**
 * Intégration : le compte connecté vient du module Utilisateurs (connexion commune à tout TERRAQ).
 * On le relie à la table « utilisateurs » du blog PAR L'E-MAIL (ligne créée au premier passage),
 * pour garder les articles, likes et commentaires liés à leur auteur.
 * Rôles : ADMIN → administrateur, MODERATEUR et CONSEILLER → conseiller, AGRICULTEUR et CLIENT → agriculteur (membre).
 */
function currentUser(): ?array {
    static $cache = false;
    if ($cache !== false) return $cache;
    $compte = terraqCompte();
    if ($compte === null) return $cache = null;
    $role = ['ADMIN' => 'administrateur', 'MODERATEUR' => 'conseiller', 'CONSEILLER' => 'conseiller'][$compte['role']] ?? 'agriculteur';
    $nom = mb_substr(terraqNomComplet(), 0, 100);
    $identite = 'terraq:' . $compte['id'];
    $id = query('SELECT id FROM utilisateurs WHERE identite=? OR (fournisseur=\'local\' AND LOWER(email)=LOWER(?)) ORDER BY identite=? DESC LIMIT 1',
        [$identite, $compte['email'], $identite])->fetchColumn();
    if ($id === false) {
        query("INSERT INTO utilisateurs(identite,nom,email,mot_de_passe,fournisseur,role,doit_changer_mdp) VALUES (?,?,?,NULL,'local',?,0)",
            [$identite, $nom, $compte['email'], $role]);
        $id = db()->lastInsertId();
    } else {
        query('UPDATE utilisateurs SET nom=?, role=?, actif=1, doit_changer_mdp=0 WHERE id=?', [$nom, $role, $id]);
    }
    return $cache = (query('SELECT ' . USER_FIELDS . ' FROM utilisateurs WHERE id=?', [$id])->fetch() ?: null);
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
        \App\Models\UserBlog::touchLogin((int)$row['id']);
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
    $ca = __DIR__ . '/cacert.pem';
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
