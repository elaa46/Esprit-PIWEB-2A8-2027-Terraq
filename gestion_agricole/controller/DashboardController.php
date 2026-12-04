<?php
declare(strict_types=1);

class DashboardController
{
    public function index(): void
    {
        requireLogin();
        $db=Database::getConnection();
        $admin=isAdmin();
        if ($admin) {
            $stats=[
                'users'=>(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
                'exploitations'=>(int)$db->query('SELECT COUNT(*) FROM exploitation')->fetchColumn(),
                'parcelles'=>(int)$db->query('SELECT COUNT(*) FROM parcelle')->fetchColumn(),
                'surface'=>(float)$db->query('SELECT COALESCE(SUM(surface),0) FROM parcelle')->fetchColumn(),
            ];
            $alerts=$this->surfaceAlerts($db,null);
            render('dashboard/index',['stats'=>$stats,'alerts'=>$alerts],'Tableau de bord administrateur');
        } else {
            $uid=(int)currentUser()['id'];
            $stmt=$db->prepare('SELECT COUNT(*) FROM exploitation WHERE user_id=:uid'); $stmt->execute(['uid'=>$uid]); $ex=(int)$stmt->fetchColumn();
            $stmt=$db->prepare('SELECT COUNT(*) FROM parcelle p INNER JOIN exploitation e ON e.id=p.exploitation_id WHERE e.user_id=:uid'); $stmt->execute(['uid'=>$uid]); $pa=(int)$stmt->fetchColumn();
            $stmt=$db->prepare('SELECT COALESCE(SUM(p.surface),0) FROM parcelle p INNER JOIN exploitation e ON e.id=p.exploitation_id WHERE e.user_id=:uid'); $stmt->execute(['uid'=>$uid]); $surface=(float)$stmt->fetchColumn();
            $stats=['exploitations'=>$ex,'parcelles'=>$pa,'surface'=>$surface];
            $alerts=$this->surfaceAlerts($db,$uid);
            renderFarmerView('dashboard/index',['stats'=>$stats,'alerts'=>$alerts],'Mon espace agricole');
        }
    }

    private function surfaceAlerts(PDO $db, ?int $uid): array
    {
        $sql='SELECT e.id,e.nom,e.surface_totale,COALESCE(SUM(p.surface),0) AS surface_utilisee FROM exploitation e LEFT JOIN parcelle p ON p.exploitation_id=e.id';
        $params=[];
        if ($uid!==null) { $sql.=' WHERE e.user_id=:uid'; $params['uid']=$uid; }
        $sql.=' GROUP BY e.id,e.nom,e.surface_totale ORDER BY e.nom';
        $stmt=$db->prepare($sql); $stmt->execute($params); $alerts=[];
        foreach ($stmt->fetchAll() as $row) {
            $remaining=(float)$row['surface_totale']-(float)$row['surface_utilisee'];
            $ratio=(float)$row['surface_totale']>0 ? $remaining/(float)$row['surface_totale'] : 0;
            if ($ratio<=0.10) $alerts[]=['nom'=>$row['nom'],'remaining'=>$remaining,'ratio'=>max(0,$ratio)*100];
        }
        return $alerts;
    }
}
