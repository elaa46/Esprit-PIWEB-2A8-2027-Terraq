<?php
// =========================================================
// MaterielAdminController (BackOffice) : CRUD du matériel par l'administrateur
// Les requêtes PDO et la validation sont dans controllers/FrontOffice/location/MaterielController.php
// =========================================================
require_once __DIR__ . '/../../FrontOffice/location/MaterielController.php';

class MaterielAdminController
{
    private $materielC;

    public function __construct() { $this->materielC = new MaterielController(); }

    /** READ : données de la vue materiels.php (recherche + catégorie) */
    public function liste()
    {
        $recherche = trim((string) ($_GET['q'] ?? ''));
        $categorie = (string) ($_GET['categorie'] ?? '');
        return ['recherche' => $recherche, 'categorie' => $categorie, 'materiels' => $this->materielC->liste($recherche, $categorie)];
    }

    /** Données de la vue materiel.php (ajouter ou modifier) */
    public function formulaire()
    {
        $idModif = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $materiel = $idModif ? $this->materielC->trouver($idModif) : null;
        return ['materiel' => $materiel, 'titre' => $materiel ? 'Modifier le matériel' : 'Ajouter du matériel'];
    }

    /** CREATE / UPDATE : renvoie les erreurs de saisie, ou redirige si tout va bien */
    public function enregistrer($id)
    {
        if ($id && !$this->materielC->trouver($id)) {
            rediriger('index.php?page=materiels');
        }
        [$materiel, $erreurs] = $this->materielC->valider($_POST, $id);
        if (!$erreurs) {
            $this->materielC->enregistrer($materiel);
            flash($id ? 'Matériel modifié.' : 'Matériel ajouté.');
            rediriger('index.php?page=materiels');
        }
        return $erreurs;
    }

    /** DELETE : refusé si le matériel a des locations */
    public function supprimer($id)
    {
        $probleme = $this->materielC->supprimer($id);
        flash($probleme ?? 'Matériel supprimé.', $probleme ? 'err' : 'ok');
        rediriger('index.php?page=materiels');
    }
}
