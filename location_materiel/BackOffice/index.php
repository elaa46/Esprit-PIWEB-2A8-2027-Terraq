<?php
// =========================================================
// admin.php : BACKOFFICE du module Location de matériel (rôle ADMIN)
//   ?page=dashboard | materiels | materiel | locations | location
// =========================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/controllers/MaterielController.php';
require_once __DIR__ . '/controllers/LocationController.php';

terraqExigerRole(ROLES_ADMIN);   // vérifié à CHAQUE page du BackOffice
$compte = terraqCompte();
$materielC = new MaterielController();
$locationC = new LocationController();
$pages = ['dashboard', 'materiels', 'materiel', 'locations', 'location'];
$page = in_array($_GET['page'] ?? '', $pages, true) ? $_GET['page'] : 'dashboard';
$erreurs = [];
$saisie = [];

// ---------- Formulaires (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf()) {
        flash('Formulaire expiré. Réessayez.', 'err');
        rediriger('admin.php?page=' . $page);
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $saisie = $_POST;

    switch ($action) {
        case 'enregistrerMateriel':
            if ($id && !$materielC->trouver($id)) {
                rediriger('admin.php?page=materiels');
            }
            [$materiel, $erreurs] = $materielC->valider($_POST, $id);
            if (!$erreurs) {
                $materielC->enregistrer($materiel);
                flash($id ? 'Matériel modifié.' : 'Matériel ajouté.');
                rediriger('admin.php?page=materiels');
            }
            $page = 'materiel';
            break;
        case 'supprimerMateriel':
            $probleme = $materielC->supprimer($id);
            flash($probleme ?? 'Matériel supprimé.', $probleme ? 'err' : 'ok');
            rediriger('admin.php?page=materiels');
            break;
        case 'enregistrerLocation':
            $existante = $locationC->trouver($id);
            if (!$existante) {
                rediriger('admin.php?page=locations');
            }
            [$location, $erreurs] = $locationC->valider($_POST, ['id' => $existante->getIdUtilisateur()], $id, $existante->getNomClient());
            if (!$erreurs) {
                $locationC->enregistrer($location);
                $locationC->changerStatut($id, $_POST['statut'] ?? $existante->getStatut());
                flash('Location modifiée (montant recalculé : ' . dt($location->getMontant()) . ').');
                rediriger('admin.php?page=locations');
            }
            $page = 'location';
            break;
        case 'statut':
            flash($locationC->changerStatut($id, $_POST['statut'] ?? '') ? 'Statut mis à jour.' : 'Statut invalide.');
            rediriger('admin.php?page=locations');
            break;
        case 'supprimerLocation':
            $locationC->supprimer($id);
            flash('Location supprimée.');
            rediriger('admin.php?page=locations');
            break;
    }
}

// ---------- Données de la page ----------
$titres = ['dashboard' => 'Tableau de bord', 'materiels' => 'Matériel', 'materiel' => 'Matériel', 'locations' => 'Locations', 'location' => 'Modifier la location'];
$titre = $titres[$page];
switch ($page) {
    case 'dashboard':
        $stats = $locationC->statistiques();
        $materiels = $materielC->liste();
        $dernieres = array_slice($locationC->liste(), 0, 5);
        break;
    case 'materiels':
        $recherche = trim((string) ($_GET['q'] ?? ''));
        $categorie = (string) ($_GET['categorie'] ?? '');
        $materiels = $materielC->liste($recherche, $categorie);
        break;
    case 'materiel':
        $idModif = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $materiel = $idModif ? $materielC->trouver($idModif) : null;
        $titre = $materiel ? 'Modifier le matériel' : 'Ajouter du matériel';
        break;
    case 'locations':
        $statut = (string) ($_GET['statut'] ?? '');
        $recherche = trim((string) ($_GET['q'] ?? ''));
        $locations = $locationC->liste(null, $statut, $recherche);
        break;
    case 'location':
        $location = $locationC->trouver((int) ($_POST['id'] ?? $_GET['id'] ?? 0));
        if (!$location) {
            rediriger('admin.php?page=locations');
        }
        $materiels = $materielC->liste();
        break;
}

require __DIR__ . '/views/back/layout.php';
