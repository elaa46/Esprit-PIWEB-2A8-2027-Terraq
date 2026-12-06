<?php
// =========================================================
// index.php : POINT D'ENTRÉE UNIQUE du module Registre des récoltes (routeur MVC)
//   index.php?page=accueil | registre | recolte | fiche | categories | categorie | admin
// Le contrôleur fait les requêtes et les vérifications, les vues (views/pages/) affichent.
// =========================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/controllers/RegistreController.php';

// 1. Accès : compte TERRAQ connecté avec le rôle Agriculteur ou Administrateur (sinon page 403 commune)
terraqExigerRole(ROLES_ESPACE);
$compte = terraqCompte();
$estAdmin = terraqARole(ROLES_ADMIN);

// 2. Quel registre ? Le sien, ou celui d'un agriculteur choisi par l'administrateur (?owner=)
$owner = $compte['id'];
$adminMode = false;
$nomProprietaire = terraqNomComplet();
$agriculteurs = [];
if ($estAdmin) {
    $agriculteurs = RegistreController::agriculteurs();
    if (isset($_GET['owner'])) {
        foreach ($agriculteurs as $a) {
            if ((int) $a['id'] === (int) $_GET['owner']) {
                $owner = (int) $a['id'];
                $nomProprietaire = $a['nom'];
                $adminMode = true;
            }
        }
    }
}

$registre = new RegistreController($owner);
$page = (string) ($_GET['page'] ?? 'accueil');
$pages = ['accueil', 'registre', 'recolte', 'fiche', 'categories', 'categorie', 'admin'];
if (!in_array($page, $pages, true)) {
    $page = 'accueil';
}
if ($page === 'admin' && !$estAdmin) {
    terraqExigerRole(ROLES_ADMIN);  // affiche la page 403
}

$categories = $registre->categories();
$erreurs = [];
$saisie = [];  // valeurs saisies, réaffichées en cas d'erreur

// 3. Formulaires envoyés (POST) : jeton CSRF obligatoire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf()) {
        flash('Formulaire expiré. Réessayez.', 'err');
        rediriger(url($page));
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $saisie = $_POST;

    if ($action === 'enregistrerRecolte') {
        if ($id && !$registre->recolte($id)) {
            flash('Récolte introuvable.', 'err');
            rediriger(url('registre'));
        }
        [$recolte, $erreurs] = $registre->validerRecolte($_POST, $categories, $id);
        if (!$erreurs) {
            $registre->enregistrerRecolte($recolte);
            flash($id ? 'Récolte modifiée.' : 'Récolte ajoutée.');
            rediriger(url('registre'));
        }
        $page = 'recolte';
    } elseif ($action === 'supprimerRecolte') {
        flash($registre->supprimerRecolte($id) ? 'Récolte supprimée.' : 'Récolte introuvable.', 'ok');
        rediriger(url('registre'));
    } elseif ($action === 'enregistrerCategorie') {
        if ($id && !isset($categories[$id])) {
            flash('Catégorie introuvable.', 'err');
            rediriger(url('categories'));
        }
        [$categorie, $erreurs] = $registre->validerCategorie($_POST, $id);
        if (!$erreurs) {
            $registre->enregistrerCategorie($categorie);
            flash($id ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
            rediriger(url('categories'));
        }
        $page = 'categorie';
    } elseif ($action === 'supprimerCategorie') {
        $probleme = $registre->supprimerCategorie($id, $categories);
        flash($probleme ?? 'Catégorie supprimée.', $probleme ? 'err' : 'ok');
        rediriger(url('categories'));
    }
}

// 4. Données de la page demandée
$titres = ['accueil' => 'Mon espace', 'registre' => 'Registre des récoltes', 'recolte' => 'Récolte',
    'fiche' => 'Fiche de récolte', 'categories' => 'Catégories', 'categorie' => 'Catégorie', 'admin' => 'Administration'];
$titre = $titres[$page];
$donnees = [];

switch ($page) {
    case 'accueil':
        $donnees['recoltes'] = $registre->recoltes();
        $donnees['bilan'] = $registre->bilanParCategorie();
        break;
    case 'registre':
        $donnees['recherche'] = trim((string) ($_GET['q'] ?? ''));
        $donnees['filtreCategorie'] = (int) ($_GET['categorie'] ?? 0);
        $donnees['tri'] = in_array($_GET['tri'] ?? '', ['recent', 'oldest', 'weight'], true) ? $_GET['tri'] : 'recent';
        $donnees['recoltes'] = $registre->recoltes($donnees['recherche'], $donnees['filtreCategorie'], $donnees['tri']);
        $donnees['total'] = count($registre->recoltes());
        break;
    case 'recolte':
        $idModif = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $donnees['recolte'] = $idModif ? $registre->recolte($idModif) : null;
        if ($idModif && !$donnees['recolte']) {
            flash('Récolte introuvable.', 'err');
            rediriger(url('registre'));
        }
        $titre = $idModif ? 'Modifier la récolte' : 'Ajouter une récolte';
        break;
    case 'fiche':
        $donnees['recolte'] = $registre->recolte((int) ($_GET['id'] ?? 0));
        if (!$donnees['recolte']) {
            flash('Récolte introuvable.', 'err');
            rediriger(url('registre'));
        }
        break;
    case 'categorie':
        $idModif = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $donnees['categorie'] = $categories[$idModif] ?? null;
        $titre = $idModif ? 'Modifier la catégorie' : 'Ajouter une catégorie';
        break;
}

// 5. Affichage : layout commun (views/includes/) + page
extract($donnees);
require __DIR__ . '/views/layout.php';
