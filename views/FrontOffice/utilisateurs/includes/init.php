<?php
// Chargé en premier par chaque page du FrontOffice :
// configuration + session sécurisée + utilisateur connecté + fonctions d'affichage
require_once __DIR__ . '/../../../../config/utilisateurs.php';  // on charge le fichier config.php
require_once __DIR__ . '/../../../../config/Securite.php';  // on charge le fichier Securite.php
require_once __DIR__ . '/../../../../controllers/FrontOffice/utilisateurs/AuthController.php';  // on charge le contrôleur AuthController
require_once __DIR__ . '/icons.php';  // on charge le fichier icons.php
require_once __DIR__ . '/helpers.php';  // on charge le fichier helpers.php

$moi = AuthController::utilisateur();   // null si personne n'est connecté
