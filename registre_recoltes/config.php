<?php
// =========================================================
// config.php : configuration du module Registre des récoltes
// Chargé en premier par FrontOffice/index.php et BackOffice/index.php
// =========================================================

// --- Base de données (XAMPP) ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'terraq_recoltes');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- Compte et session : communs à tout TERRAQ (module Utilisateurs) ---
require_once __DIR__ . '/../assets/terraq_compte.php';
terraqDemarrerSession();

// Rôles autorisés
const ROLES_ESPACE = ['AGRICULTEUR', 'ADMIN'];   // espace « Mon registre »
const ROLES_ADMIN  = ['ADMIN'];                  // administration de tous les registres

date_default_timezone_set('Africa/Tunis');

// Connexion PDO unique (Singleton)
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // une erreur SQL lève une exception
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // lignes en tableaux associatifs
                    PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées
                ]
            );
        }
        return self::$pdo;
    }
}

// En-têtes de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// ---------- Petites fonctions utiles ----------

// Échappe un texte avant de l'afficher (protection XSS)
function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Adresse d'une page du module. En mode administration, on garde le registre choisi (?owner=)
function url($page, array $params = [])
{
    global $adminMode, $owner;
    if (!empty($adminMode) && in_array($page, ['accueil', 'registre', 'recolte', 'categories', 'categorie', 'fiche'], true)) {
        $params += ['owner' => $owner];
    }
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

// CSS et JS communs au FrontOffice et au BackOffice : dossier FrontOffice/views/assets/
function asset($chemin)
{
    return '../FrontOffice/views/assets/' . $chemin;
}

// Message affiché une seule fois
function flash($message = null, $type = 'ok')
{
    if ($message !== null) {
        $_SESSION['recoltes_flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['recoltes_flash'] ?? null;
    unset($_SESSION['recoltes_flash']);
    return $f;
}

function rediriger($adresse)
{
    header('Location: ' . $adresse, true, 303);
    exit;
}

// ---------- Protection CSRF ----------
function jetonCsrf()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function champCsrf()
{
    return '<input type="hidden" name="csrf_token" value="' . e(jetonCsrf()) . '">';
}

function verifierCsrf()
{
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}

// ---------- Affichage ----------
function kg($poids)
{
    return rtrim(rtrim(number_format((float) $poids, 2, ',', ' '), '0'), ',') . ' kg';
}

function dateFr($iso)
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $iso);
    return $d ? $d->format('d/m/Y') : $iso;
}
