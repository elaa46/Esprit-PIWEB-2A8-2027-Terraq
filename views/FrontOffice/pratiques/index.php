<?php
// Point d'entrée du FrontOffice : index.php?c=<contrôleur>&a=<action> (les droits sont vérifiés dans config/pratiques/Router.php)
require __DIR__ . '/../../../config/pratiques.php';
Router::dispatch('front');
