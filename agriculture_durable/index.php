<?php
// Point d'entrée du module : redirige vers le FrontOffice (les anciennes adresses index.php?c=...&a=... marchent toujours)
$params = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';  // on garde ?c=...&a=...&id=...
header('Location: FrontOffice/index.php' . $params);  // redirection
exit;  // on arrête le script
