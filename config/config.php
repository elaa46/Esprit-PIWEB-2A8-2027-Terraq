<?php
// =========================================================
// config/config.php : configuration COMMUNE à tous les modules TERRAQ
// (une seule classe « config », une seule session, les mêmes petites fonctions partout)
//
// Chaque module a son propre fichier config/<module>.php qui contient :
//     require_once __DIR__ . '/config.php';
//     ouvrirModule('<module>', '<nom de sa base>');
// =========================================================
require_once __DIR__ . '/terraq_compte.php';                          // compte commun + terraqUrl()

// =========================================================
// Connexion à la base de données : patron Singleton + PDO
// Chaque module garde SA base : une connexion par base, créée une seule fois
// =========================================================
class config
{
    private static $base = null;                                      // base du module ouvert
    private static $connexions = [];                                  // nom de la base => connexion PDO

    // Appelée par ouvrirModule() : choisit la base du module
    public static function choisirBase($base)
    {
        self::$base = $base;
    }

    // config::getConnexion() : la connexion du module ouvert
    public static function getConnexion()
    {
        $base = self::$base;
        if (!isset(self::$connexions[$base])) {                       // on crée la connexion seulement la première fois
            try {
                self::$connexions[$base] = new PDO(
                    'mysql:host=localhost;dbname=' . $base . ';charset=utf8mb4', // serveur + nom de la base + encodage
                    'root',                                           // utilisateur MySQL de XAMPP
                    '',                                               // mot de passe (vide par défaut sur XAMPP)
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,  // une erreur SQL lance une exception
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // les lignes reviennent en tableaux associatifs
                        PDO::ATTR_EMULATE_PREPARES => false           // vraies requêtes préparées (anti injection SQL)
                    ]
                );
            } catch (Exception $e) {
                die('Erreur de connexion à la base de données.');     // pas de détail technique affiché
            }
        }
        return self::$connexions[$base];
    }
}

// =========================================================
// Ouvre un module : ses adresses, sa base, la session commune et les en-têtes de sécurité
// Exemple : ouvrirModule('boutique', 'terraq_market');
// =========================================================
function ouvrirModule($module, $base)
{
    define('FO_URL', terraqUrl('views/FrontOffice/' . $module . '/')); // adresse des pages du FrontOffice
    define('BO_URL', terraqUrl('views/BackOffice/' . $module . '/index.php')); // point d'entrée du BackOffice
    define('ASSETS_URL', terraqUrl('assets/' . $module . '/'));       // fichiers statiques du module (css, js, img)
    define('IMG_URL', ASSETS_URL . 'img/');                           // images du module
    config::choisirBase($base);
    terraqDemarrerSession();                                          // une seule session pour tout TERRAQ
    entetesSecurite();                                                // en-têtes HTTP de sécurité
}

// En-têtes HTTP de sécurité, envoyés avec chaque page
function entetesSecurite()
{
    header('X-Frame-Options: DENY');                                  // interdit d'afficher le site dans une iframe
    header('X-Content-Type-Options: nosniff');                        // le navigateur ne devine pas le type des fichiers
    header('Referrer-Policy: same-origin');                           // on n'envoie pas nos adresses aux autres sites
    header("Content-Security-Policy: default-src 'self'; "            // par défaut : seulement notre propre site
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " // styles : notre CSS + Google Fonts
        . "font-src 'self' https://fonts.gstatic.com; "               // polices : Google Fonts
        . "img-src 'self' data:; "                                    // images : notre site + petites images en data:
        . "script-src 'self'");                                       // scripts : seulement nos fichiers .js
}

// =========================================================
// Petites fonctions utiles partagées par tous les modules
// (function_exists : un module peut garder sa propre version dans son fichier config/<module>.php)
// =========================================================

// Échappe un texte avant de l'afficher dans le HTML (protection XSS)
if (!function_exists('e')) {
    function e($texte)
    {
        return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
    }
}

// Message affiché une seule fois (toast) : flash("texte") pour l'enregistrer, flash() pour le lire
if (!function_exists('flash')) {
    function flash($message = null, $type = 'success')
    {
        if ($message !== null) {                                          // si on donne un message...
            $_SESSION['flash'] = ['message' => $message, 'type' => $type]; // ...on le garde pour la page suivante
            return null;
        }
        $f = $_SESSION['flash'] ?? null;                                  // sinon on lit le message en attente
        unset($_SESSION['flash']);                                        // et on l'efface : il ne s'affiche qu'une fois
        return $f;
    }
}

// Redirige vers une autre page et arrête le script
if (!function_exists('rediriger')) {
    function rediriger($url)
    {
        header('Location: ' . $url);
        exit;
    }
}
