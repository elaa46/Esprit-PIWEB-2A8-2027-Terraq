<?php
// Point d'entrée du BackOffice (rôle ADMIN, vérifié à chaque page par Auth::requireArea('back') dans core/Router.php)
// index.php?c=dashboard|pratique|exploitation&a=<action> : les listes et fiches communes viennent de FrontOffice/views/
require __DIR__ . '/../config.php';
Router::dispatch('back');
