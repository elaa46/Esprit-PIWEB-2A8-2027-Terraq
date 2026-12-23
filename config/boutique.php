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

// Pourcentage d'une valeur par rapport à un maximum, arrondi de 5 en 5 (0, 5, 10 ... 100).
// Il sert à choisir une classe CSS : pourcentage(30, 60) donne 50, donc la classe « largeur-50 ».
function pourcentage($valeur, $maximum)
{
    if ($maximum <= 0) {                                              // pas de division par zéro
        return 0;
    }
    $resultat = round($valeur / $maximum * 100 / 5) * 5;              // arrondi au multiple de 5 le plus proche
    if ($resultat > 100) {                                            // une barre ne dépasse jamais 100 %
        $resultat = 100;
    }
    return $resultat;
}

// Nom affiché unique pour la colonne username (UNIQUE) : « Prénom Nom », ou « Prénom Nom (n° id) » s'il est déjà pris
function nomUniqueTerraq($db, $nom, $id)
{
    $req = $db->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
    $req->execute(['u' => $nom]);
    if ($req->fetchColumn() > 0) {                                    // nom déjà utilisé : on ajoute le numéro
        $nom = $nom . ' (' . $id . ')';
    }
    return substr($nom, 0, 50);                                       // la colonne accepte 50 caractères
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

    $role = 'user';
    if ($compte['role'] === 'ADMIN') {                                // seul l'administrateur ouvre le BackOffice
        $role = 'admin';
    }

    // Ce compte existe-t-il déjà dans la boutique ?
    $db = config::getConnexion();
    $req = $db->prepare('SELECT id FROM users WHERE email = :email');
    $req->execute(['email' => $compte['email']]);
    $id = $req->fetchColumn();                                        // l'id, ou false s'il n'existe pas

    if ($id === false) {                                              // première visite : on crée le compte lié
        // mot de passe au hasard, jamais utilisé : on se connecte par le module Utilisateurs
        $motDePasse = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $req = $db->prepare('INSERT INTO users (username, email, password, role) VALUES (:u, :e, :p, :r)');
        $req->execute([
            'u' => nomUniqueTerraq($db, terraqNomComplet(), $compte['id']),
            'e' => $compte['email'],
            'p' => $motDePasse,
            'r' => $role
        ]);
        $id = $db->lastInsertId();
    } else {                                                          // compte connu : le rôle suit le module Utilisateurs
        $req = $db->prepare('UPDATE users SET role = :r WHERE id = :id');
        $req->execute(['r' => $role, 'id' => $id]);
    }

    $_SESSION['user_id'] = (int) $id;
    $_SESSION['username'] = terraqNomComplet();
    $_SESSION['role'] = $role;
}

lierCompteTerraq();                                                   // à chaque page : le compte commun est relié à la boutique
