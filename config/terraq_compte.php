<?php
// =========================================================
// config/terraq_compte.php : UN SEUL COMPTE pour tous les modules TERRAQ
//
// - Les comptes et les rôles sont ceux du module Utilisateurs (base terraq_utilisateurs,
//   tables utilisateur + role). C'est la seule page de connexion de la plateforme.
// - Tous les modules partagent UNE session PHP nommée TERRAQ : quand on se connecte une fois,
//   on est connecté partout. Quand on se déconnecte, on est déconnecté partout.
// - Rôles : ADMIN, MODERATEUR, AGRICULTEUR, CLIENT, CONSEILLER (table role).
//
// Fonctions principales :
//   terraqDemarrerSession()          → ouvre la session commune
//   terraqCompte()                   → le compte connecté (tableau) ou null
//   terraqARole(['ADMIN', ...])      → le compte connecté a-t-il un de ces rôles ?
//   terraqExigerConnexion()          → page réservée aux membres connectés
//   terraqExigerRole(['ADMIN'])      → page réservée à certains rôles (sinon page 403)
//   terraqUrlConnexion() / terraqUrlInscription() / terraqFormDeconnexion()
// =========================================================

require_once __DIR__ . '/terraq.php';

// Base des comptes (celle du module Utilisateurs)
const TERRAQ_DB_HOTE    = 'localhost';
const TERRAQ_DB_COMPTES = 'terraq_utilisateurs';
const TERRAQ_DB_USER    = 'root';
const TERRAQ_DB_PASS    = '';

const TERRAQ_SESSION    = 'TERRAQ'; // nom du cookie de la session commune
const TERRAQ_INACTIVITE = 1800;     // 30 minutes sans activité = déconnexion

// ---------- Session commune ----------
if (!function_exists('terraqDemarrerSession')) {
    function terraqDemarrerSession()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;                                     // déjà ouverte
        }
        ini_set('session.use_strict_mode', '1');        // refuse les identifiants de session inventés
        ini_set('session.use_only_cookies', '1');       // jamais d'identifiant dans l'adresse
        session_name(TERRAQ_SESSION);
        session_set_cookie_params([
            'lifetime' => 0,                            // cookie supprimé à la fermeture du navigateur
            'path'     => '/',                          // valable pour tous les modules du site
            'httponly' => true,                         // invisible pour JavaScript (protection XSS)
            'samesite' => 'Lax',                        // pas envoyé par les formulaires d'autres sites (protection CSRF)
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

// ---------- Connexion PDO à la base des comptes (Singleton) ----------
if (!function_exists('terraqDbComptes')) {
    function terraqDbComptes()
    {
        static $pdo = null;
        if ($pdo === null) {
            $pdo = new PDO(
                'mysql:host=' . TERRAQ_DB_HOTE . ';dbname=' . TERRAQ_DB_COMPTES . ';charset=utf8mb4',
                TERRAQ_DB_USER,
                TERRAQ_DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        }
        return $pdo;
    }
}

// Empreinte du navigateur (même calcul que Securite::empreinte du module Utilisateurs)
if (!function_exists('terraqEmpreinte')) {
    function terraqEmpreinte()
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    }
}

// Vide la session (compte supprimé, bloqué, session expirée...)
if (!function_exists('terraqViderSession')) {
    function terraqViderSession()
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

// ---------- Le compte connecté ----------
// Renvoie ['id', 'nom', 'prenom', 'email', 'role', 'nomRole', 'accesBackOffice'] ou null
if (!function_exists('terraqCompte')) {
    function terraqCompte()
    {
        static $compte = false;                         // on ne lit la base qu'une fois par page
        if ($compte !== false) {
            return $compte;
        }
        terraqDemarrerSession();
        $id = (int) ($_SESSION['idUtilisateur'] ?? 0);  // clé écrite par le module Utilisateurs à la connexion
        if ($id < 1) {
            return $compte = null;
        }
        // Règles de sécurité de la session (atelier Sessions) : inactivité et vol de session
        if (time() - (int) ($_SESSION['derniereActivite'] ?? 0) > TERRAQ_INACTIVITE
            || !hash_equals((string) ($_SESSION['empreinte'] ?? ''), terraqEmpreinte())) {
            terraqViderSession();
            return $compte = null;
        }
        $req = terraqDbComptes()->prepare(
            'SELECT u.idUtilisateur AS id, u.nom, u.prenom, u.email, u.statut,
                    r.code AS role, r.nom AS nomRole, r.accesBackOffice
             FROM utilisateur u INNER JOIN role r ON r.idRole = u.idRole
             WHERE u.idUtilisateur = :id'
        );
        $req->execute(['id' => $id]);
        $u = $req->fetch();
        if (!$u || $u['statut'] !== 'actif') {          // compte supprimé ou bloqué entre-temps
            terraqViderSession();
            return $compte = null;
        }
        $_SESSION['derniereActivite'] = time();         // la session reste ouverte tant qu'on navigue
        $u['id'] = (int) $u['id'];
        $u['accesBackOffice'] = (int) $u['accesBackOffice'];
        return $compte = $u;
    }
}

// Le compte connecté a-t-il un de ces rôles ?
if (!function_exists('terraqARole')) {
    function terraqARole(array $roles)
    {
        $c = terraqCompte();
        return $c !== null && in_array($c['role'], $roles, true);
    }
}

// Nom affiché (« Prénom Nom »)
if (!function_exists('terraqNomComplet')) {
    function terraqNomComplet()
    {
        $c = terraqCompte();
        return $c ? trim($c['prenom'] . ' ' . $c['nom']) : '';
    }
}

// ---------- Adresses de la connexion commune ----------
if (!function_exists('terraqUrlConnexion')) {
    function terraqUrlConnexion($retour = null)
    {
        $retour = $retour ?? ($_SERVER['REQUEST_URI'] ?? terraqUrl('index.php'));
        return terraqUrl('views/FrontOffice/utilisateurs/connexion.php') . '?retour=' . urlencode($retour);
    }
}
if (!function_exists('terraqUrlInscription')) {
    function terraqUrlInscription()
    {
        return terraqUrl('views/FrontOffice/utilisateurs/inscription.php');
    }
}
if (!function_exists('terraqUrlProfil')) {
    function terraqUrlProfil()
    {
        return terraqUrl('views/FrontOffice/utilisateurs/profil.php');
    }
}

// Jeton CSRF de la déconnexion commune
if (!function_exists('terraqJeton')) {
    function terraqJeton()
    {
        terraqDemarrerSession();
        if (empty($_SESSION['terraq_jeton'])) {
            $_SESSION['terraq_jeton'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['terraq_jeton'];
    }
}

// Bouton « Déconnexion » (formulaire POST + jeton : un lien piégé ne peut pas déconnecter)
if (!function_exists('terraqFormDeconnexion')) {
    function terraqFormDeconnexion($classeBouton = '', $texte = 'Déconnexion')
    {
        return '<form method="post" action="' . terraqUrl('views/FrontOffice/commun/deconnexion.php') . '" class="terraq-logout">'
            . '<input type="hidden" name="terraq_jeton" value="' . htmlspecialchars(terraqJeton(), ENT_QUOTES, 'UTF-8') . '">'
            . '<button type="submit" class="' . htmlspecialchars($classeBouton, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($texte, ENT_QUOTES, 'UTF-8') . '</button></form>';
    }
}

// ---------- Contrôle d'accès ----------
if (!function_exists('terraqExigerConnexion')) {
    function terraqExigerConnexion()
    {
        if (terraqCompte() === null) {
            header('Location: ' . terraqUrlConnexion());
            exit;
        }
    }
}

if (!function_exists('terraqExigerRole')) {
    function terraqExigerRole(array $roles)
    {
        terraqExigerConnexion();
        if (!terraqARole($roles)) {
            http_response_code(403);                    // 403 = accès interdit
            $rolesAutorises = $roles;
            require __DIR__ . '/../views/FrontOffice/commun/403.php';
            exit;
        }
    }
}
