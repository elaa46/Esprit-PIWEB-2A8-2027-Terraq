<?php
// =========================================================
// config/utilisateurs.php : réglages du module Utilisateurs (compte commun)
// =========================================================
require_once __DIR__ . '/config.php';                                 // partie commune à tous les modules
ouvrirModule('utilisateurs', 'terraq_utilisateurs');                  // adresses, base, session, sécurité

define('AVATAR_DIR', __DIR__ . '/../assets/utilisateurs/img/avatars/'); // dossier des photos de profil
define('AVATAR_URL', IMG_URL . 'avatars/');                           // adresse web des photos

// ---------- Règles de sécurité (faciles à retrouver et à expliquer) ----------
define('SESSION_DUREE_INACTIVITE', 30 * 60);   // déconnexion après 30 min sans activité
define('MAX_TENTATIVES', 5);                    // nombre d'erreurs de mot de passe autorisées...
define('DUREE_BLOCAGE_MINUTES', 15);            // ...avant de bloquer le compte 15 minutes
define('DUREE_LIEN_RESET_MINUTES', 30);         // un lien "mot de passe oublié" vaut 30 minutes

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
