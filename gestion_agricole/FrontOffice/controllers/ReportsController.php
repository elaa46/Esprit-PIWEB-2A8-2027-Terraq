<?php
declare(strict_types=1);

class ReportsController
{
    private PDO $db;
    public function __construct() { requireLogin(); $this->db=Database::getConnection(); }
    private function scope(string $alias='e'): array
    {
        if (isAdmin()) return ['',[]];
        return [" WHERE {$alias}.user_id=:uid",['uid'=>(int)currentUser()['id']]];
    }
    public function statistics(): void
    {
        [$where,$params]=$this->scope('e');
        $sql='SELECT COUNT(DISTINCT e.id) AS farms,COUNT(p.id) AS plots,COALESCE(SUM(p.surface),0) AS total_surface FROM exploitation e LEFT JOIN parcelle p ON p.exploitation_id=e.id'.$where;
        $stmt=$this->db->prepare($sql); $stmt->execute($params); $totals=$stmt->fetch();
        $sql='SELECT p.culture,COUNT(*) AS plots,COALESCE(SUM(p.surface),0) AS surface FROM parcelle p INNER JOIN exploitation e ON e.id=p.exploitation_id'.$where.' GROUP BY p.culture ORDER BY surface DESC';
        $stmt=$this->db->prepare($sql); $stmt->execute($params); $byCulture=$stmt->fetchAll();
        $sql='SELECT p.type_sol,COUNT(*) AS plots,COALESCE(SUM(p.surface),0) AS surface FROM parcelle p INNER JOIN exploitation e ON e.id=p.exploitation_id'.$where.' GROUP BY p.type_sol ORDER BY surface DESC';
        $stmt=$this->db->prepare($sql); $stmt->execute($params); $bySoil=$stmt->fetchAll();
        $sql='SELECT e.id,e.nom,e.surface_totale,COALESCE(SUM(p.surface),0) AS used FROM exploitation e LEFT JOIN parcelle p ON p.exploitation_id=e.id'.$where.' GROUP BY e.id ORDER BY e.nom';
        $stmt=$this->db->prepare($sql); $stmt->execute($params); $capacity=[];
        foreach ($stmt->fetchAll() as $r) { $remaining=(float)$r['surface_totale']-(float)$r['used']; $r['remaining']=$remaining; $r['percent']=(float)$r['surface_totale']>0?100*(float)$r['used']/(float)$r['surface_totale']:0; $capacity[]=$r; }
        $data=['totals'=>$totals,'byCulture'=>$byCulture,'bySoil'=>$bySoil,'capacity'=>$capacity];
        if (isAdmin()) render('reports/statistics',$data,'Statistiques agricoles'); else renderFarmerView('reports/statistics',$data,'Statistiques agricoles');
    }
    public function recommendations(): void
    {
        [$where,$params]=$this->scope('e');
        $sql='SELECT DISTINCT p.type_sol FROM parcelle p INNER JOIN exploitation e ON e.id=p.exploitation_id'.$where.' ORDER BY p.type_sol';
        $stmt=$this->db->prepare($sql); $stmt->execute($params); $soils=$stmt->fetchAll(PDO::FETCH_COLUMN);
        $rules=[
            'sableux'=>['Carotte','Pomme de terre','Melon'],'argileux'=>['Chou','Brocoli','Fève'],
            'limoneux'=>['Blé','Maïs','Légumineuses'],'calcaire'=>['Lavande','Thym','Romarin'],
            'humifère'=>['Salade','Épinard','Fraise'],
        ];
        $recommendations=[];
        foreach ($soils as $soil) {
            $soilName = (string)$soil;
            $key = function_exists('mb_strtolower') ? mb_strtolower($soilName, 'UTF-8') : strtolower($soilName);
            $recommendations[] = ['soil'=>$soil, 'crops'=>$rules[$key] ?? ['Faire analyser le sol avant de choisir une culture']];
        }
        if (!$recommendations) $recommendations[]=['soil'=>'Aucun type de sol renseigné','crops'=>['Ajoutez une parcelle avec son type de sol pour obtenir des suggestions.']];
        $data=['recommendations'=>$recommendations];
        if (isAdmin()) render('reports/recommendations',$data,'Recommandations de cultures'); else renderFarmerView('reports/recommendations',$data,'Recommandations de cultures');
    }
}
