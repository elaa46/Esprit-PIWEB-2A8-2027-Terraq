<?php
// =========================================================
// FrontOffice/index.php : FRONTOFFICE du module Location de matériel (routeur)
//   ?page=catalogue      → le matériel à louer (public)
//   ?page=louer          → réserver / modifier une location (membre connecté)
//   ?page=mes-locations  → mes locations, modifier ou annuler
// =========================================================
require_once __DIR__ . '/../../../config/location.php';
require_once __DIR__ . '/../../../controllers/FrontOffice/location/MaterielController.php';
require_once __DIR__ . '/../../../controllers/FrontOffice/location/LocationController.php';

$materielC = new MaterielController();
$locationC = new LocationController();
$page = in_array($_GET['page'] ?? '', ['catalogue', 'louer', 'mes-locations'], true) ? $_GET['page'] : 'catalogue';
$compte = terraqCompte();
$erreurs = [];
$saisie = [];

// Louer et voir ses locations : compte TERRAQ avec le rôle Agriculteur, Client ou Administrateur
if ($page !== 'catalogue') {
    terraqExigerRole(ROLES_LOCATION);
}

// ---------- Formulaires (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    terraqExigerRole(ROLES_LOCATION);
    if (!verifierCsrf()) {
        flash('Formulaire expiré. Réessayez.', 'err');
        rediriger('index.php?page=' . $page);
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $existante = $id ? $locationC->trouver($id) : null;

    // Un membre ne touche qu'à SES locations, et seulement avant leur début
    if ($id && (!$existante || $existante->getIdUtilisateur() !== $compte['id'] || !$existante->estModifiable())) {
        flash('Cette location ne peut plus être modifiée.', 'err');
        rediriger('index.php?page=mes-locations');
    }

    if ($action === 'louer') {
        $saisie = $_POST;
        [$location, $erreurs] = $locationC->valider($_POST, $compte, $id, $existante ? $existante->getNomClient() : null);
        if (!$erreurs) {
            $locationC->enregistrer($location);
            flash(($id ? 'Location modifiée' : 'Demande de location envoyée') . ' : ' . dt($location->getMontant()) . ' pour ' . $location->getNbJours() . ' jour(s).');
            rediriger('index.php?page=mes-locations');
        }
        $page = 'louer';
    } elseif ($action === 'annuler' && $existante) {
        $locationC->changerStatut($id, 'Annulée');
        flash('Location annulée.');
        rediriger('index.php?page=mes-locations');
    }
}

// ---------- Données de la page ----------
$titre = ['catalogue' => 'Location de matériel', 'louer' => 'Louer du matériel', 'mes-locations' => 'Mes locations'][$page];
if ($page === 'catalogue') {
    $recherche = trim((string) ($_GET['q'] ?? ''));
    $categorie = (string) ($_GET['categorie'] ?? '');
    $materiels = $materielC->liste($recherche, $categorie, true);
} elseif ($page === 'louer') {
    $materiels = $materielC->liste('', '', true);
    $idModif = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
    $location = $idModif ? $locationC->trouver($idModif) : null;
    if ($idModif && (!$location || $location->getIdUtilisateur() !== $compte['id'] || !$location->estModifiable())) {
        flash('Cette location ne peut plus être modifiée.', 'err');
        rediriger('index.php?page=mes-locations');
    }
    $materielChoisi = (int) ($saisie['idMateriel'] ?? ($location ? $location->getIdMateriel() : ($_GET['materiel'] ?? 0)));
    $titre = $location ? 'Modifier ma location' : 'Louer du matériel';
} else {
    $locations = $locationC->liste($compte['id']);
}

require __DIR__ . '/layout.php';
