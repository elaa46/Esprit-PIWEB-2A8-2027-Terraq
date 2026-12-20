<?php
// =========================================================
// EspaceController : formulaires et données des pages d'UN registre
// Utilisé par les deux routeurs :
//   FrontOffice/index.php → l'agriculteur, sur son propre registre
//   BackOffice/index.php  → l'administrateur, sur le registre de l'agriculteur choisi
// Les requêtes PDO et la validation sont dans RegistreController.php.
// =========================================================
require_once __DIR__ . '/RegistreController.php';

class EspaceController
{
    // Pages autorisées et leur titre
    const TITRES = ['accueil' => 'Mon espace', 'registre' => 'Registre des récoltes', 'recolte' => 'Récolte',
        'fiche' => 'Fiche de récolte', 'categories' => 'Catégories', 'categorie' => 'Catégorie'];

    private $registre;     // RegistreController du propriétaire
    private $categories;   // catégories de ce registre

    public function __construct(RegistreController $registre)
    {
        $this->registre = $registre;
        $this->categories = $registre->categories();
    }

    /**
     * Formulaires envoyés (POST) : jeton CSRF obligatoire.
     * Si tout va bien on redirige ; sinon on renvoie [page à réafficher, erreurs, valeurs saisies].
     */
    public function traiterFormulaire($page)
    {
        $erreurs = [];
        $saisie = [];  // valeurs saisies, réaffichées en cas d'erreur
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [$page, $erreurs, $saisie];
        }
        if (!verifierCsrf()) {
            flash('Formulaire expiré. Réessayez.', 'err');
            rediriger(url($page));
        }
        $registre = $this->registre;
        $categories = $this->categories;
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
        return [$page, $erreurs, $saisie];
    }

    /** Données de la page demandée (les clés deviennent les variables de la vue) */
    public function donnees($page)
    {
        $registre = $this->registre;
        $donnees = ['titre' => self::TITRES[$page], 'categories' => $this->categories];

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
                $donnees['titre'] = $idModif ? 'Modifier la récolte' : 'Ajouter une récolte';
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
                $donnees['categorie'] = $this->categories[$idModif] ?? null;
                $donnees['titre'] = $idModif ? 'Modifier la catégorie' : 'Ajouter une catégorie';
                break;
        }
        return $donnees;
    }
}
