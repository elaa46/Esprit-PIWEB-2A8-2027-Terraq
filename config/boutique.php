<?php
// =========================================================
// config/boutique.php : réglages du module Boutique (Vente et E-commerce)
// Chargé en premier par toutes les pages de la boutique (FrontOffice et BackOffice)
// =========================================================
require_once __DIR__ . '/config.php';                                 // partie commune à tous les modules
ouvrirModule('boutique', 'terraq_market');                            // adresses, base, session, sécurité

// --- Règles métier de la livraison (faciles à retrouver et à modifier) ---
define('SEUIL_LIVRAISON_GRATUITE', 100);                              // livraison offerte à partir de 100 DT
define('FRAIS_LIVRAISON', 7);                                         // sinon 7 DT

// Affiche un prix au format tunisien : 12,50 DT
function prix($montant)
{
    return number_format((float) $montant, 2, ',', ' ') . ' DT';      // 2 décimales, virgule, espace pour les milliers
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

lierCompteTerraq();                                                   // à chaque page : le compte commun est relié à la boutique
