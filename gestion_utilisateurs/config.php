<?php
// =========================================================
// TERRAQ - Gestion des utilisateurs : configuration commune
// =========================================================

// Adresse du module, calculée toute seule (marche dans htdocs/ ou dans htdocs/les taches/)
function calculerBaseUrl()
{
    $racine = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''); // dossier htdocs
    $module = str_replace('\\', '/', __DIR__);                        // dossier de ce module
    if ($racine === '' || stripos($module, $racine) !== 0) {          // module hors de htdocs (rare)
        return '';
    }
    $chemin = substr($module, strlen($racine));                       // ex : "/les taches/gestion_utilisateurs"
    return implode('/', array_map('rawurlencode', explode('/', $chemin))); // les espaces deviennent %20
}
define('BASE_URL', calculerBaseUrl());                                // ex : /les%20taches/gestion_utilisateurs
define('FO_URL', BASE_URL . '/FrontOffice/views/');  // constante FO_URL
define('BO_URL', BASE_URL . '/BackOffice/index.php');  // constante BO_URL
define('ASSETS_URL', BASE_URL . '/FrontOffice/views/assets/');  // constante ASSETS_URL
define('IMG_URL', ASSETS_URL . 'img/');  // constante IMG_URL
define('AVATAR_DIR', __DIR__ . '/FrontOffice/views/assets/img/avatars/');  // constante AVATAR_DIR
define('AVATAR_URL', IMG_URL . 'avatars/');  // constante AVATAR_URL

// ---------- Règles de sécurité (faciles à retrouver et à expliquer) ----------
define('SESSION_DUREE_INACTIVITE', 30 * 60);   // déconnexion après 30 min sans activité
define('MAX_TENTATIVES', 5);                    // nombre d'erreurs de mot de passe autorisées...
define('DUREE_BLOCAGE_MINUTES', 15);            // ...avant de bloquer le compte 15 minutes
define('DUREE_LIEN_RESET_MINUTES', 30);         // un lien "mot de passe oublié" vaut 30 minutes

// Connexion à la base de données (PDO) - même principe que le cours
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            try {  // on essaie...
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=terraq_utilisateurs;charset=utf8mb4',
                    'root',
                    '',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false   // vraies requêtes préparées côté MySQL
                    ]
                );
            } catch (Exception $e) {  // ...et si une erreur arrive
                die('Erreur de connexion à la base de données.'); // pas de détail technique affiché
            }
        }
        return self::$pdo;
    }
}

// ---------- Session sécurisée ----------
function demarrerSession()
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');      // refuse les identifiants de session inventés
    ini_set('session.use_only_cookies', '1');     // jamais d'identifiant dans l'URL
    ini_set('session.cookie_httponly', '1');      // cookie invisible pour JavaScript (atelier Sessions, partie 5.5)
    ini_set('session.cookie_samesite', 'Strict'); // cookie jamais envoyé depuis un autre site (anti CSRF)
    session_name('TERRAQ_USERS');
    session_set_cookie_params([
        'lifetime' => 0,          // le cookie disparaît à la fermeture du navigateur
        'path'     => '/',        // le nom TERRAQ_USERS suffit à séparer ce module des autres
        'httponly' => true,       // JavaScript ne peut pas lire le cookie (protection XSS)
        'samesite' => 'Strict',   // le cookie n'est pas envoyé depuis un autre site (protection CSRF)
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();  // on démarre la session
}

// En-têtes de sécurité envoyés avec chaque page
function entetesSecurite()
{
    header('X-Frame-Options: DENY');                  // la page ne peut pas être affichée dans une iframe
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');           // on n'envoie pas l'adresse de nos pages aux autres sites
    header("Content-Security-Policy: default-src 'self'; "                  // par défaut : seulement notre site
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " // styles : notre CSS + Google Fonts
        . "font-src 'self' https://fonts.gstatic.com; "                     // polices Google
        . "img-src 'self' data:; script-src 'self'");                       // images locales ; scripts : nos fichiers .js seulement
}

// ---------- Petites fonctions utiles ----------

// Échappe un texte avant de l'afficher (protection XSS)
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Message affiché une seule fois (toast)
function flash($message = null, $type = 'success')
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];  // on garde « flash » dans la session
        return null;  // rien à renvoyer
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);  // on retire cette donnée de la session
    return $f;
}

function rediriger($url)
{
    header('Location: ' . $url);  // redirection
    exit;  // on arrête le script
}

// Date lisible : "il y a 3 h", "hier", "12/11/2026"
function ilYa($date)
{
    if (!$date) return 'jamais';
    $secondes = time() - strtotime($date);
    if ($secondes < 60) return "à l'instant";
    if ($secondes < 3600) return 'il y a ' . floor($secondes / 60) . ' min';
    if ($secondes < 86400) return 'il y a ' . floor($secondes / 3600) . ' h';
    if ($secondes < 172800) return 'hier';
    if ($secondes < 7 * 86400) return 'il y a ' . floor($secondes / 86400) . ' jours';
    return date('d/m/Y', strtotime($date));
}

demarrerSession();
entetesSecurite();

?>
