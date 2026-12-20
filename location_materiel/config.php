<?php
// =========================================================
// config.php : configuration du module Location de matériel
// Chargé en premier par FrontOffice/index.php et BackOffice/index.php
// =========================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'terraq_location');
define('DB_USER', 'root');
define('DB_PASS', '');

// Règles métier (constantes faciles à retrouver)
const REMISE_DUREE_JOURS = 7;    // à partir de 7 jours de location...
const REMISE_TAUX        = 0.10; // ...10 % de remise
const DUREE_MAX_JOURS    = 60;   // une location dure au maximum 60 jours

// Compte et session communs à tout TERRAQ (module Utilisateurs)
require_once __DIR__ . '/../assets/terraq_compte.php';
terraqDemarrerSession();
const ROLES_LOCATION = ['AGRICULTEUR', 'CLIENT', 'ADMIN'];   // peuvent louer
const ROLES_ADMIN    = ['ADMIN'];                             // BackOffice

date_default_timezone_set('Africa/Tunis');

// Connexion PDO unique (Singleton)
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// ---------- Fonctions utiles ----------
function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// CSS et JS communs au FrontOffice et au BackOffice : dossier FrontOffice/views/assets/
// ?v=<date de modification> : le navigateur recharge le CSS/JS dès qu'il change (sinon il garde l'ancien en cache)
function asset($chemin) { $f = __DIR__ . '/FrontOffice/views/assets/' . $chemin; return '../FrontOffice/views/assets/' . $chemin . (is_file($f) ? '?v=' . filemtime($f) : ''); }

function dt($montant) { return number_format((float) $montant, 2, ',', ' ') . ' DT'; }

function dateFr($iso) { return $iso ? date('d/m/Y', strtotime($iso)) : '—'; }

function rediriger($adresse) { header('Location: ' . $adresse, true, 303); exit; }

function flash($message = null, $type = 'ok')
{
    if ($message !== null) {
        $_SESSION['location_flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['location_flash'] ?? null;
    unset($_SESSION['location_flash']);
    return $f;
}

// ---------- Protection CSRF ----------
function jetonCsrf()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function champCsrf() { return '<input type="hidden" name="csrf_token" value="' . e(jetonCsrf()) . '">'; }
function verifierCsrf()
{
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}
