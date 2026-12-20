<?php
// Point d'entrée du module : redirige vers le FrontOffice (les anciennes adresses index.php?page=... marchent toujours)
$params = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';  // on garde ?page=...&id=...
header('Location: FrontOffice/index.php' . $params);  // redirection
exit;  // on arrête le script
