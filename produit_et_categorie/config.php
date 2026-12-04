<?php
// =========================================================
// config.php : configuration commune du module Produits & Catégories
// Chargé en premier par toutes les pages (FrontOffice et BackOffice)
// =========================================================

// --- Adresse du module, calculée toute seule (marche dans htdocs/ ou htdocs/les taches/) ---
function calculerBaseUrl()
{
    $racine = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''); // dossier htdocs (avec des / partout)
    $module = str_replace('\\', '/', __DIR__);                        // dossier de ce module
    if ($racine === '' || stripos($module, $racine) !== 0) {          // cas rare : module hors de htdocs
        return '';                                                    // on se place à la racine du site
    }
    $chemin = substr($module, strlen($racine));                       // ex : "/les taches/produit_et_categorie"
    return implode('/', array_map('rawurlencode', explode('/', $chemin))); // les espaces deviennent %20
}
define('BASE_URL', calculerBaseUrl());                                // ex : /les%20taches/produit_et_categorie
define('ASSETS_URL', BASE_URL . '/FrontOffice/views/assets/');       // dossier des fichiers statiques (css, js, img)
define('IMG_URL', ASSETS_URL . 'img/');                              // adresse web des images
define('IMG_DIR', __DIR__ . '/FrontOffice/views/assets/img/');       // chemin des images sur le disque (pour l'upload)
define('FO_URL', BASE_URL . '/FrontOffice/views/');                  // adresse des pages du FrontOffice
define('BO_URL', BASE_URL . '/BackOffice/index.php');                // point d'entrée unique du BackOffice

// --- Règles de session (atelier "Sessions et Sécurité") ---
define('SESSION_DUREE_INACTIVITE', 1800);                            // 30 minutes sans activité = déconnexion

// =========================================================
// Connexion à la base de données : patron Singleton + PDO
// =========================================================
class config
{
    private static $pdo = null;                                       // la connexion unique, partagée par toute l'application

    public static function getConnexion()                             // méthode statique : on l'appelle avec config::getConnexion()
    {
        if (self::$pdo === null) {                                    // on crée la connexion seulement la première fois
            try {                                                     // on essaie de se connecter...
                self::$pdo = new PDO(                                 // ...avec PDO, la façon sécurisée de parler à MySQL
                    'mysql:host=localhost;dbname=terraq_catalogue;charset=utf8mb4', // serveur + nom de la base + encodage
                    'root',                                           // utilisateur MySQL de XAMPP
                    '',                                               // mot de passe (vide par défaut sur XAMPP)
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,  // une erreur SQL lance une exception (pas d'échec silencieux)
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // les lignes reviennent en tableaux associatifs
                        PDO::ATTR_EMULATE_PREPARES => false           // vraies requêtes préparées côté MySQL (anti injection SQL)
                    ]
                );
            } catch (Exception $e) {                                  // si la connexion échoue...
                die('Erreur de connexion à la base de données.');     // ...on arrête sans afficher de détails techniques
            }
        }
        return self::$pdo;                                            // on renvoie toujours la même connexion
    }
}

// =========================================================
// Session sécurisée (les ini_set doivent être AVANT session_start)
// =========================================================
function demarrerSession()
{
    if (session_status() !== PHP_SESSION_NONE) {                      // si la session est déjà ouverte...
        return;                                                       // ...on ne fait rien
    }
    ini_set('session.use_strict_mode', '1');                          // refuse les identifiants de session inventés par un pirate
    ini_set('session.cookie_httponly', '1');                          // le cookie PHPSESSID est invisible pour JavaScript (anti vol XSS)
    ini_set('session.cookie_samesite', 'Lax');                        // le cookie n'est pas envoyé depuis un site tiers (anti CSRF)
    // ini_set('session.cookie_secure', '1');                         // à activer seulement si le site est en HTTPS
    session_name('TERRAQ_CATALOGUE');                                 // nom de cookie propre à ce module
    session_start();                                                  // on démarre (ou on reprend) la session

    // Expiration par inactivité : 30 min sans requête = session vidée
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_DUREE_INACTIVITE)) {
        $_SESSION = [];                                               // on efface toutes les données
        session_destroy();                                            // on supprime le fichier de session côté serveur
        session_start();                                              // on repart avec une session neuve et vide
    }
    $_SESSION['last_activity'] = time();                              // on note l'heure de cette requête
}

// =========================================================
// En-têtes HTTP de sécurité (envoyés avec chaque page)
// =========================================================
function entetesSecurite()
{
    header('X-Frame-Options: DENY');                                  // interdit d'afficher le site dans une iframe (clickjacking)
    header('X-Content-Type-Options: nosniff');                        // le navigateur ne devine pas le type des fichiers
    header('Referrer-Policy: strict-origin-when-cross-origin');       // limite les infos envoyées aux autres sites
    header("Content-Security-Policy: default-src 'self'; "            // par défaut : seulement notre propre site
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " // styles : notre CSS + Google Fonts
        . "font-src 'self' https://fonts.gstatic.com; "               // polices : Google Fonts
        . "img-src 'self' data:; "                                    // images : notre site + petites images en data:
        . "script-src 'self'");                                       // scripts : seulement nos fichiers .js (pas de script injecté)
}

// =========================================================
// Petites fonctions utiles partagées par tout le module
// =========================================================

// Échappe un texte avant de l'afficher dans le HTML (protection XSS)
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');    // < > " ' & deviennent du texte inoffensif
}

// Affiche un prix au format tunisien : 12,50 DT
function prix($montant)
{
    return number_format((float) $montant, 2, ',', ' ') . ' DT';      // 2 décimales, virgule, espace pour les milliers
}

// Message affiché une seule fois (toast) : flash("texte") pour l'enregistrer, flash() pour le lire
function flash($message = null, $type = 'success')
{
    if ($message !== null) {                                          // si on donne un message...
        $_SESSION['flash'] = ['message' => $message, 'type' => $type]; // ...on le garde en session pour la page suivante
        return null;                                                  // rien à renvoyer
    }
    $f = $_SESSION['flash'] ?? null;                                  // sinon on lit le message en attente
    unset($_SESSION['flash']);                                        // et on l'efface : il ne s'affiche qu'une fois
    return $f;                                                        // on renvoie le message (ou null)
}

// Redirige vers une autre page et arrête le script
function rediriger($url)
{
    header('Location: ' . $url);                                      // le navigateur va aller à cette adresse
    exit;                                                             // on arrête tout de suite l'exécution
}

// Nom d'un mois à partir de son numéro (1 = Janvier). $court = true donne "Jan"
function nomMois($numero, $court = false)
{
    $mois = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']; // les 12 mois
    $nom = $mois[((int) $numero - 1) % 12];                           // le tableau commence à 0, donc on retire 1
    return $court ? mb_substr($nom, 0, 3) : $nom;                     // version courte (3 lettres) ou complète
}

// --- Ordre imposé par l'atelier : 1. session sécurisée  2. expiration  3. en-têtes ---
demarrerSession();                                                    // 1 + 2 : session + expiration par inactivité
entetesSecurite();                                                    // 3 : en-têtes HTTP de sécurité

?>
