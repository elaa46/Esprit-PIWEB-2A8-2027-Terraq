<?php
// =========================================================
// config/catalogue.php : réglages du module Produits et Catégories
// =========================================================
require_once __DIR__ . '/config.php';                                 // partie commune : base, compte et session TERRAQ, e(), flash()
ouvrirModule('catalogue', 'terraq_catalogue');                        // adresses, base, en-têtes de sécurité
define('IMG_DIR', __DIR__ . '/../assets/catalogue/img/');             // chemin des images sur le disque (pour l'upload)

// --- Règles de session (atelier "Sessions et Sécurité") ---
define('SESSION_DUREE_INACTIVITE', 1800);                            // 30 minutes sans activité = déconnexion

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

// Affiche un prix au format tunisien : 12,50 DT
function prix($montant)
{
    return number_format((float) $montant, 2, ',', ' ') . ' DT';      // 2 décimales, virgule, espace pour les milliers
}

// =========================================================
// Liaison avec le module Vente et E-commerce (sans fusion : un simple lien)
// La boutique cherche déjà avec ?q=... : on lui envoie le nom du produit.
// terraqUrl() calcule l'adresse depuis le dossier du projet (marche partout dans htdocs).
// =========================================================
function lienBoutique($nomProduit)
{
    return terraqUrl('views/FrontOffice/boutique/boutique.php') . '?q=' . rawurlencode($nomProduit);
}

// Nom d'un mois à partir de son numéro (1 = Janvier). $court = true donne "Jan"
function nomMois($numero, $court = false)
{
    $mois = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']; // les 12 mois
    $nom = $mois[((int) $numero - 1) % 12];                           // le tableau commence à 0, donc on retire 1
    return $court ? mb_substr($nom, 0, 3) : $nom;                     // version courte (3 lettres) ou complète
}

lierCompteTerraq();                                                   // relie le compte TERRAQ à la table users du module
