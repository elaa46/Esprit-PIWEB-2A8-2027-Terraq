<?php
// Ancienne adresse du BackOffice : redirige vers BackOffice/ (les anciennes adresses admin.php?page=... marchent toujours)
$params = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';  // on garde ?page=...&id=...
header('Location: BackOffice/index.php' . $params);  // redirection
exit;  // on arrête le script
