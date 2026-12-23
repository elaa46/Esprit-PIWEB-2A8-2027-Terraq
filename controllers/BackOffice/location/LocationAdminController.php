<?php
// =========================================================
// LocationAdminController (BackOffice) : gestion de toutes les locations par l'administrateur
// Les requêtes PDO et la validation sont dans controllers/FrontOffice/location/LocationController.php
// =========================================================
require_once __DIR__ . '/../../FrontOffice/location/MaterielController.php';
require_once __DIR__ . '/../../FrontOffice/location/LocationController.php';

class LocationAdminController
{
    private $locationC;

    public function __construct() { $this->locationC = new LocationController(); }

    /** READ : données de la vue locations.php (recherche + statut) */
    public function liste()
    {
        $statut = (string) ($_GET['statut'] ?? '');
        $recherche = trim((string) ($_GET['q'] ?? ''));
        return ['statut' => $statut, 'recherche' => $recherche, 'locations' => $this->locationC->liste(null, $statut, $recherche)];
    }

    /** Données de la vue location.php (modifier une location) */
    public function formulaire()
    {
        $location = $this->locationC->trouver((int) ($_POST['id'] ?? $_GET['id'] ?? 0));
        if (!$location) {
            rediriger('index.php?page=locations');
        }
        return ['location' => $location, 'materiels' => (new MaterielController())->liste()];
    }

    /** UPDATE : renvoie les erreurs de saisie, ou redirige si tout va bien (le montant est recalculé) */
    public function enregistrer($id)
    {
        $existante = $this->locationC->trouver($id);
        if (!$existante) {
            rediriger('index.php?page=locations');
        }
        [$location, $erreurs] = $this->locationC->valider($_POST, ['id' => $existante->getIdUtilisateur()], $id, $existante->getNomClient());
        if (!$erreurs) {
            $this->locationC->enregistrer($location);
            $this->locationC->changerStatut($id, $_POST['statut'] ?? $existante->getStatut());
            flash('Location modifiée (montant recalculé : ' . dt($location->getMontant()) . ').');
            rediriger('index.php?page=locations');
        }
        return $erreurs;
    }

    /** UPDATE rapide du statut depuis la liste */
    public function changerStatut($id)
    {
        flash($this->locationC->changerStatut($id, $_POST['statut'] ?? '') ? 'Statut mis à jour.' : 'Statut invalide.');
        rediriger('index.php?page=locations');
    }

    /** DELETE */
    public function supprimer($id)
    {
        $this->locationC->supprimer($id);
        flash('Location supprimée.');
        rediriger('index.php?page=locations');
    }
}
