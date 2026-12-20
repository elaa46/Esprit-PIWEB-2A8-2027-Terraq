<?php
// Point d'entrée du module : redirige vers le FrontOffice (les anciennes adresses index.php?controller=...&action=... marchent toujours).
// Un administrateur est ensuite envoyé dans le BackOffice par FrontOffice/index.php.
$params = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: FrontOffice/index.php' . $params);
exit;
