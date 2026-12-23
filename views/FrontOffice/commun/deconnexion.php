<?php
// views/FrontOffice/commun/deconnexion.php : déconnexion COMMUNE à tous les modules (une seule session TERRAQ)
// Seulement en POST avec le jeton : un lien piégé sur un autre site ne peut pas déconnecter.
require_once __DIR__ . '/../../../config/terraq_compte.php';
terraqDemarrerSession();
$jeton = $_POST['terraq_jeton'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_string($jeton) && !empty($_SESSION['terraq_jeton'])
    && hash_equals($_SESSION['terraq_jeton'], $jeton)) {
    $_SESSION = [];                                                   // on vide la session
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']); // cookie expiré
    session_destroy();                                                // fichier de session supprimé
}
header('Location: ' . terraqUrl('index.php'));                       // retour au portail
exit;
