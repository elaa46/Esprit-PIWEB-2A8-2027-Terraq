<?php
// =========================================================
// BackOffice/index.php : BACKOFFICE du module Location de matériel (rôle ADMIN), routeur
//   ?page=dashboard | materiels | materiel | locations | location
// Les contrôleurs d'administration réutilisent les contrôleurs et les modèles du FrontOffice.
// =========================================================
require_once __DIR__ . '/../../../config/location.php';
require_once __DIR__ . '/../../../controllers/BackOffice/location/DashboardLocationController.php';
require_once __DIR__ . '/../../../controllers/BackOffice/location/MaterielAdminController.php';
require_once __DIR__ . '/../../../controllers/BackOffice/location/LocationAdminController.php';

terraqExigerRole(ROLES_ADMIN);   // vérifié à CHAQUE page du BackOffice
$compte = terraqCompte();

// page => [contrôleur, méthode qui prépare les données, titre]
$pages = [
    'dashboard' => ['DashboardLocationController', 'index', 'Tableau de bord'],
    'materiels' => ['MaterielAdminController', 'liste', 'Matériel'],
    'materiel'  => ['MaterielAdminController', 'formulaire', 'Matériel'],
    'locations' => ['LocationAdminController', 'liste', 'Locations'],
    'location'  => ['LocationAdminController', 'formulaire', 'Modifier la location'],
];
// action d'un formulaire => [contrôleur, méthode, page à réafficher s'il y a des erreurs]
$actions = [
    'enregistrerMateriel' => ['MaterielAdminController', 'enregistrer', 'materiel'],
    'supprimerMateriel'   => ['MaterielAdminController', 'supprimer', 'materiels'],
    'enregistrerLocation' => ['LocationAdminController', 'enregistrer', 'location'],
    'statut'              => ['LocationAdminController', 'changerStatut', 'locations'],
    'supprimerLocation'   => ['LocationAdminController', 'supprimer', 'locations'],
];

$page = $_GET['page'] ?? '';
$page = is_string($page) && isset($pages[$page]) ? $page : 'dashboard';
$erreurs = [];
$saisie = [];

// ---------- Formulaires (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf()) {
        flash('Formulaire expiré. Réessayez.', 'err');
        rediriger('index.php?page=' . $page);
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $saisie = $_POST;

    if (is_string($action) && isset($actions[$action])) {
        [$classe, $methode, $pageErreur] = $actions[$action];
        $erreurs = (new $classe())->$methode($id);   // si tout va bien, la méthode redirige et on s'arrête là
        $page = $pageErreur;                         // sinon on réaffiche le formulaire avec les erreurs
    }
}

// ---------- Données de la page ----------
[$classe, $methode, $titre] = $pages[$page];
extract((new $classe())->$methode());   // ['materiels' => ...] devient la variable $materiels de la vue

require __DIR__ . '/layout.php';
