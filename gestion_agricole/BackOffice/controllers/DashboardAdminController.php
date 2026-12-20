<?php
declare(strict_types=1);
require_once __DIR__ . '/../../FrontOffice/controllers/DashboardController.php';

/** Tableau de bord de l'administrateur : totaux et alertes de toutes les exploitations. */
class DashboardAdminController extends DashboardController
{
    public function index(): void
    {
        requireAdmin();
        $db=Database::getConnection();
        $stats=[
            'users'=>(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'exploitations'=>(int)$db->query('SELECT COUNT(*) FROM exploitation')->fetchColumn(),
            'parcelles'=>(int)$db->query('SELECT COUNT(*) FROM parcelle')->fetchColumn(),
            'surface'=>(float)$db->query('SELECT COALESCE(SUM(surface),0) FROM parcelle')->fetchColumn(),
        ];
        $alerts=$this->surfaceAlerts($db,null);
        render('dashboard/index',['stats'=>$stats,'alerts'=>$alerts],'Tableau de bord administrateur');
    }
}
