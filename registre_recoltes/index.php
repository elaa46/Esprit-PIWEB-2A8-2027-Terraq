<?php
// Point d'entrée du module : redirige vers le FrontOffice ou le BackOffice.
// Les anciennes adresses marchent toujours : index.php?page=registre → FrontOffice,
// index.php?page=admin ou index.php?page=...&owner=4 (registre choisi par l'administrateur) → BackOffice
$dossier = ($_GET['page'] ?? '') === 'admin' || isset($_GET['owner']) ? 'BackOffice' : 'FrontOffice';
$params = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';  // on garde ?page=...&id=...
header('Location: ' . $dossier . '/index.php' . $params);  // redirection
exit;  // on arrête le script
