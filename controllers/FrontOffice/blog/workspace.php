<?php
declare(strict_types=1);

function farmerPlot(int $id, int $userId): ?array {
    return query('SELECT p.*, e.localisation FROM parcelles p JOIN exploitations e ON e.id=p.exploitation_id WHERE p.id=? AND e.utilisateur_id=?',
        [$id,$userId])->fetch() ?: null;
}

function workspace(array $user): array {
    $id = $user['id'];
    $canContent = \App\Core\Authz::can($user, 'contents.manage');
    $canOversight = \App\Core\Authz::can($user, 'oversight.view');
    $canUsers = \App\Core\Authz::can($user, 'users.manage');
    $water = 'FROM consommation c JOIN parcelles p ON p.id=c.parcelle_id JOIN exploitations e ON e.id=p.exploitation_id WHERE e.utilisateur_id=?';
    return [
        'farms'=>query('SELECT * FROM exploitations WHERE utilisateur_id=? ORDER BY nom', [$id])->fetchAll(),
        'plots'=>query('SELECT p.*, e.nom AS exploitation, e.localisation FROM parcelles p JOIN exploitations e ON e.id=p.exploitation_id WHERE e.utilisateur_id=? ORDER BY p.nom', [$id])->fetchAll(),
        'water'=>query('SELECT c.*,p.nom AS parcelle ' . $water . ' ORDER BY date_releve DESC,c.id DESC', [$id])->fetchAll(),
        'plans'=>query('SELECT i.*,p.nom AS parcelle FROM irrigation i JOIN parcelles p ON p.id=i.parcelle_id JOIN exploitations e ON e.id=p.exploitation_id WHERE e.utilisateur_id=? ORDER BY date_prevue', [$id])->fetchAll(),
        'actions'=>query('SELECT a.*,e.nom AS exploitation FROM actions_durables a JOIN exploitations e ON e.id=a.exploitation_id WHERE e.utilisateur_id=? ORDER BY date_action DESC', [$id])->fetchAll(),
        'guides'=>query('SELECT * FROM guides WHERE publie=1 ORDER BY categorie,titre')->fetchAll(),
        'contents'=>$canContent ? query('SELECT * FROM guides ORDER BY categorie,titre')->fetchAll() : [],
        'recommendations'=>query('SELECT d.*,p.nom AS parcelle FROM demandes_ia d LEFT JOIN parcelles p ON p.id=d.parcelle_id WHERE d.utilisateur_id=? ORDER BY d.id DESC LIMIT 50', [$id])->fetchAll(),
        'oversight'=>$canOversight ? [
            'farms'=>query('SELECT e.nom, e.localisation, u.nom AS titulaire FROM exploitations e JOIN utilisateurs u ON u.id=e.utilisateur_id ORDER BY e.nom')->fetchAll(),
            'recommendations'=>query('SELECT d.source,d.cree_le,p.nom AS parcelle FROM demandes_ia d LEFT JOIN parcelles p ON p.id=d.parcelle_id ORDER BY d.id DESC LIMIT 50')->fetchAll(),
            'accounts'=>$canUsers ? (int)query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn() : null
        ] : null
    ];
}

function saveWorkspace(array $user, array $data): never {
    // Règles métier Suivi 2 validées côté serveur, avant toute écriture PDO.

    $entities = [
        'farms'=>['exploitations', ['nom'=>100,'localisation'=>120,'superficie'=>'positive'], null],
        'plots'=>['parcelles', ['nom'=>100,'exploitation_id'=>'farm','superficie'=>'positive','sol'=>80,'culture'=>-80], 'exploitation_id'],
        'water'=>['consommation', ['parcelle_id'=>'plot','date_releve'=>'date','volume'=>'nonnegative','methode'=>80], 'parcelle_id'],
        'plans'=>['irrigation', ['parcelle_id'=>'plot','date_prevue'=>'date','objectif'=>'positive'], 'parcelle_id'],
        'actions'=>['actions_durables', ['exploitation_id'=>'farm','titre'=>100,'categorie'=>80,'date_action'=>'date'], 'exploitation_id'],
        'contents'=>['guides', ['titre'=>120,'categorie'=>80,'contenu'=>4000,'publie'=>'boolean'], null]
    ];
    $entity = clean($data['entity'] ?? null);
    if (!isset($entities[$entity])) send(404,['error'=>'Module inconnu.']);
    if ($entity === 'contents' && !\App\Core\Authz::can($user, 'contents.manage')) send(403,['error'=>'Accès refusé : droits insuffisants.']);
    [$table,$fields,$parent] = $entities[$entity];
    $operation = $data['operation'] ?? null;
    if (!in_array($operation,['create','update','delete'],true)) send(400,['error'=>'Action invalide.']);
    $owner = (int)$user['id'];
    $id = $data['id'] ?? null;
    if ($operation !== 'create') {
        $scope = match ($parent) {
            'parcelle_id'=>' AND parcelle_id IN (SELECT p.id FROM parcelles p JOIN exploitations e ON e.id=p.exploitation_id WHERE e.utilisateur_id=?)',
            'exploitation_id'=>' AND exploitation_id IN (SELECT id FROM exploitations WHERE utilisateur_id=?)',
            default=>$entity === 'farms' ? ' AND utilisateur_id=?' : ''
        };
        $args = $scope === '' ? [$id] : [$id,$owner];
        if (!is_int($id) || !query("SELECT id FROM $table WHERE id=?$scope",$args)->fetchColumn()) send(404,['error'=>'Élément introuvable.']);
        if ($operation === 'delete') {
            if ($entity === 'farms' && (query('SELECT 1 FROM parcelles WHERE exploitation_id=?',[$id])->fetchColumn() ||
                query('SELECT 1 FROM actions_durables WHERE exploitation_id=?',[$id])->fetchColumn())) {
                send(409,['error'=>'Retirez d’abord les parcelles et actions associées.']);
            }
            if ($entity === 'plots' && (query('SELECT 1 FROM consommation WHERE parcelle_id=?',[$id])->fetchColumn() ||
                query('SELECT 1 FROM irrigation WHERE parcelle_id=?',[$id])->fetchColumn())) {
                send(409,['error'=>'Retirez d’abord les relevés et plans de cette parcelle.']);
            }
            query("DELETE FROM $table WHERE id=?$scope",$args);
            send(200,['ok'=>true]);
        }
    }
    $values = [];
    foreach ($fields as $key=>$rule) {
        $value = $data[$key] ?? null;
        if (is_int($rule)) {
            $value = clean($value);
            $valid = strlen($value) <= abs($rule)*4 && preg_match('/^.{'.($rule<0?0:1).','.abs($rule).'}$/usD',$value);
        } else {
            $valid = match ($rule) {
                'farm'=>is_int($value) && query('SELECT id FROM exploitations WHERE id=? AND utilisateur_id=?',[$value,$owner])->fetchColumn(),
                'plot'=>is_int($value) && farmerPlot($value,$owner),
                'date'=>is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)
                    && checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4)),
                'boolean'=>is_bool($value),
                default=>is_numeric($value) && is_finite((float)$value) && (float)$value <= 100000000
                    && ($rule === 'positive' ? (float)$value > 0 : (float)$value >= 0)
            };
        }
        if (!$valid) send(400,['error'=>'Vérifiez le champ « '.str_replace('_',' ',$key).' ».']);
        $values[$key] = is_bool($value) ? (int)$value : $value;
    }
    if ($entity === 'farms' || $entity === 'plots') {
        try {
            $agriculture=\App\Models\Agriculture::class;
            $name=$agriculture::validText($values['nom'],100,'nom');
            $surface=$agriculture::area($values['superficie']);
            if ($entity === 'farms') {
                if ($operation === 'update') $agriculture::validateFarmSize((int)$id,$surface);
                $agriculture::validateUnique('farms',$name,$owner,$operation==='update'?(int)$id:null);
            } else {
                $farm=(int)$values['exploitation_id'];
                $agriculture::validateCapacity($farm,$surface,$operation==='update'?(int)$id:null);
                $agriculture::validateUnique('plots',$name,$farm,$operation==='update'?(int)$id:null);
            }
        } catch (\DomainException $error) {
            send(422,['error'=>$error->getMessage()]);
        }
    }
    if ($operation === 'create') {
        if ($entity === 'farms') $values['utilisateur_id'] = $owner;
        $names = implode(',',array_keys($values));
        $bindings = implode(',',array_fill(0,count($values),'?'));
        query("INSERT INTO $table ($names) VALUES ($bindings)",array_values($values));
        send(201,['id'=>(int)db()->lastInsertId()]);
    }
    $assignments = implode(',',array_map(static fn ($field)=>"$field=?",array_keys($values)));
    query("UPDATE $table SET $assignments WHERE id=?$scope",[...array_values($values),...$args]);
    send(200,['ok'=>true]);
}
