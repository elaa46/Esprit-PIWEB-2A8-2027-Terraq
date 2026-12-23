<?php
// =========================================================
// DashboardController (BackOffice) : chiffres clés et dernières locations
// =========================================================
require_once __DIR__ . '/../../FrontOffice/location/MaterielController.php';
require_once __DIR__ . '/../../FrontOffice/location/LocationController.php';

class DashboardLocationController
{
    /** Données de la vue dashboard.php */
    public function index()
    {
        $materielC = new MaterielController();
        $locationC = new LocationController();
        return [
            'stats'     => $locationC->statistiques(),
            'materiels' => $materielC->liste(),
            'dernieres' => array_slice($locationC->liste(), 0, 5),
        ];
    }
}
