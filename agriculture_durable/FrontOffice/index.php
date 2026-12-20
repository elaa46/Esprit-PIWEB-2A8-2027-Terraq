<?php
// Point d'entrée du FrontOffice : index.php?c=pratique|exploitation&a=<action>
require __DIR__ . '/../config.php';
Router::dispatch('front');
