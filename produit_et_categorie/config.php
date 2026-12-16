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
    // Intégration : une seule session (TERRAQ) et un seul compte pour tous les modules.
    // Les réglages de sécurité (HttpOnly, SameSite, mode strict, 30 min d'inactivité) sont dans assets/terraq_compte.php
    require_once __DIR__ . '/../assets/terraq_compte.php';
    terraqDemarrerSession();
    lierCompteTerraq();
}

// Nom affiché unique pour la colonne username (UNIQUE) : « Prénom Nom », ou « Prénom Nom (n° id) » s'il est déjà pris
function nomUniqueTerraq(PDO $db, $nom, $id)
{
    $req = $db->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
    $req->execute(['u' => $nom]);
    return substr((int) $req->fetchColumn() === 0 ? $nom : $nom . ' (' . $id . ')', 0, 50);
}

// Intégration : le compte vient du module Utilisateurs (connexion commune).
// On le relie à la table users de ce module PAR L'E-MAIL (créée au premier passage),
// puis on remplit les mêmes clés de session qu'avant : le reste du module ne change pas.
function lierCompteTerraq()
{
    $compte = terraqCompte();
    if ($compte === null) {                                           // personne n'est connecté
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
        return;
    }
    $role = $compte['role'] === 'ADMIN' ? 'admin' : 'user';           // seul l'administrateur ouvre le BackOffice
    $db = config::getConnexion();
    $req = $db->prepare('SELECT id FROM users WHERE email = :email');
    $req->execute(['email' => $compte['email']]);
    $id = $req->fetchColumn();
    if ($id === false) {                                              // première visite : on crée le compte lié
        $db->prepare('INSERT INTO users (username, email, password, role) VALUES (:u, :e, :p, :r)')->execute([
            'u' => nomUniqueTerraq($db, terraqNomComplet(), $compte['id']), // « Prénom Nom » (unique)
            'e' => $compte['email'],
            'p' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), // mot de passe inutilisable : on se connecte par le module Utilisateurs
            'r' => $role,
        ]);
        $id = $db->lastInsertId();
    } else {
        $db->prepare('UPDATE users SET role = :r WHERE id = :id')->execute(['r' => $role, 'id' => $id]); // le rôle suit le module Utilisateurs
    }
    $_SESSION['user_id']  = (int) $id;
    $_SESSION['username'] = terraqNomComplet();
    $_SESSION['role']     = $role;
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

// =========================================================
// Liaison avec le module Vente et E-commerce (sans fusion : un simple lien)
// La boutique cherche déjà avec ?q=... : on lui envoie le nom du produit.
// terraqUrl() calcule l'adresse depuis le dossier du projet (marche partout dans htdocs).
// =========================================================
function lienBoutique($nomProduit)
{
    require_once __DIR__ . '/../assets/terraq.php';                   // fonctions communes (terraqUrl)
    return terraqUrl('vente_et_ecommerce/FrontOffice/views/boutique.php') . '?q=' . rawurlencode($nomProduit);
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
