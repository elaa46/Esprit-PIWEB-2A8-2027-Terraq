<?php
// =========================================================
// config/pratiques.php : réglages du module Pratiques durables
// =========================================================
require_once __DIR__ . '/config.php';                    // partie commune : classe config, compte TERRAQ, e(), flash()
ouvrirModule('pratiques', 'agriculture_durable');        // adresses, base, session, en-têtes de sécurité

date_default_timezone_set('Africa/Tunis');
define('PROJET', dirname(__DIR__));                      // racine du projet

// Charge automatiquement une classe quand on l'utilise (new Pratique(), Auth::user()...)
spl_autoload_register(function (string $classe): void {
    foreach (['models/pratiques', 'controllers/FrontOffice/pratiques', 'controllers/BackOffice/pratiques', 'config/pratiques'] as $dossier) {
        $fichier = PROJET . "/$dossier/$classe.php";
        if (is_file($fichier)) { require_once $fichier; return; }
    }
});

require_once __DIR__ . '/pratiques/helpers.php';         // petites fonctions du module (liens, dates, badges...)
