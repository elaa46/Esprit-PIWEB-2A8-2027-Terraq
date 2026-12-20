<?php
declare(strict_types=1);
namespace App\Models;

/** Entités liées : exploitations (1) -> parcelles (N), jointure PDO. */
final class Agriculture
{
    public static function catalog(): array
    {
        return [
            'farms' => query('SELECT e.id,e.utilisateur_id,e.nom,e.localisation,e.superficie,u.nom AS proprietaire,u.email AS email_proprietaire FROM exploitations e JOIN utilisateurs u ON u.id=e.utilisateur_id ORDER BY e.id DESC')->fetchAll(),
            'plots' => query('SELECT p.id,p.exploitation_id,p.nom,p.superficie,p.sol,p.culture,e.nom AS exploitation,u.nom AS proprietaire FROM parcelles p JOIN exploitations e ON e.id=p.exploitation_id JOIN utilisateurs u ON u.id=e.utilisateur_id ORDER BY p.id DESC')->fetchAll(),
            'owners' => query('SELECT id,nom,email FROM utilisateurs WHERE actif=1 ORDER BY nom')->fetchAll(),
        ];
    }

    public static function validText(mixed $value, int $max, string $field): string
    {
        $text=clean($value);
        if ($text==='' || !preg_match('/^.{1,'.$max.'}$/usD', $text)) {
            throw new \DomainException('Champ invalide : '.$field.' (1 à '.$max.' caractères).');
        }
        return $text;
    }

    public static function area(mixed $value): float
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value<=0 || (float)$value>100000000) {
            throw new \DomainException('La superficie doit être positive et inférieure à 100 000 000 ha.');
        }
        return (float)$value;
    }

    public static function validateCapacity(int $farm, float $newArea, ?int $excludePlot = null): void
    {
        $total=(float)query('SELECT COALESCE(SUM(superficie),0) FROM parcelles WHERE exploitation_id=?'.($excludePlot===null?'':' AND id<>?'), $excludePlot===null?[$farm]:[$farm,$excludePlot])->fetchColumn();
        $size=query('SELECT superficie FROM exploitations WHERE id=?',[$farm])->fetchColumn();
        if ($size===false) throw new \DomainException('Exploitation inexistante.');
        if ($total+$newArea>(float)$size+0.000001) {
            throw new \DomainException('La somme des superficies des parcelles ne peut pas dépasser celle de l’exploitation.');
        }
    }

    public static function validateFarmSize(int $farm, float $size): void
    {
        $allocated=(float)query('SELECT COALESCE(SUM(superficie),0) FROM parcelles WHERE exploitation_id=?',[$farm])->fetchColumn();
        if ($allocated>$size+0.000001) throw new \DomainException('La superficie est inférieure aux parcelles déjà enregistrées.');
    }

    public static function validateUnique(string $entity, string $name, int $parent, ?int $id = null): void
    {
        $table=$entity==='farms'?'exploitations':'parcelles';
        $column=$entity==='farms'?'utilisateur_id':'exploitation_id';
        $sql="SELECT id FROM $table WHERE $column=? AND LOWER(nom)=LOWER(?)".($id===null?'':' AND id<>?').' LIMIT 1';
        if (query($sql,$id===null?[$parent,$name]:[$parent,$name,$id])->fetchColumn()) {
            throw new \DomainException('Ce nom existe déjà dans le même espace.');
        }
    }

    public static function run(string $entity, string $operation, array $data): array
    {
        if (!in_array($entity,['farms','plots'],true) || !in_array($operation,['create','update','delete'],true)) {
            throw new \DomainException('Entité ou opération inconnue.');
        }
        $table=$entity==='farms'?'exploitations':'parcelles';
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: null;
        if ($operation!=='create' && !$id) throw new \DomainException('Identifiant invalide.');
        db()->beginTransaction();
        try {
            if ($operation!=='create' && !query("SELECT id FROM $table WHERE id=? FOR UPDATE",[$id])->fetchColumn()) {
                throw new \DomainException('Élément introuvable.');
            }
            if ($operation==='delete') {
                if ($entity==='farms' && ((int)query('SELECT COUNT(*) FROM parcelles WHERE exploitation_id=?',[$id])->fetchColumn()>0 || (int)query('SELECT COUNT(*) FROM actions_durables WHERE exploitation_id=?',[$id])->fetchColumn()>0)) {
                    throw new \DomainException('Supprimez d’abord les parcelles et actions associées.');
                }
                if ($entity==='plots' && ((int)query('SELECT COUNT(*) FROM consommation WHERE parcelle_id=?',[$id])->fetchColumn()>0 || (int)query('SELECT COUNT(*) FROM irrigation WHERE parcelle_id=?',[$id])->fetchColumn()>0)) {
                    throw new \DomainException('Supprimez d’abord les relevés et plans associés.');
                }
                query("DELETE FROM $table WHERE id=?",[$id]);
            } else {
                $name=self::validText($data['nom']??null,100,'nom');
                $size=self::area($data['superficie']??null);
                if ($entity==='farms') {
                    $owner=filter_var($data['utilisateur_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if (!$owner || !query('SELECT id FROM utilisateurs WHERE id=? AND actif=1',[$owner])->fetchColumn()) throw new \DomainException('Propriétaire actif obligatoire.');
                    $location=self::validText($data['localisation']??null,120,'localisation');
                    if ($id) self::validateFarmSize($id,$size);
                    self::validateUnique('farms',$name,(int)$owner,$id);
                    if ($operation==='create') query('INSERT INTO exploitations(utilisateur_id,nom,localisation,superficie) VALUES(?,?,?,?)',[$owner,$name,$location,$size]);
                    else query('UPDATE exploitations SET utilisateur_id=?,nom=?,localisation=?,superficie=? WHERE id=?',[$owner,$name,$location,$size,$id]);
                } else {
                    $farm=filter_var($data['exploitation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if (!$farm) throw new \DomainException('Exploitation obligatoire.');
                    // Verrouillage du parent pour protéger la règle de superficie sous concurrence.
                    if (!query('SELECT id FROM exploitations WHERE id=? FOR UPDATE',[$farm])->fetchColumn()) throw new \DomainException('Exploitation inexistante.');
                    self::validateCapacity((int)$farm,$size,$id);
                    self::validateUnique('plots',$name,(int)$farm,$id);
                    $soil=self::validText($data['sol']??null,80,'sol');
                    $crop=clean($data['culture']??'');
                    if (!preg_match('/^.{0,80}$/usD',$crop)) throw new \DomainException('Culture trop longue.');
                    if ($operation==='create') query('INSERT INTO parcelles(exploitation_id,nom,superficie,sol,culture) VALUES(?,?,?,?,?)',[$farm,$name,$size,$soil,$crop]);
                    else query('UPDATE parcelles SET exploitation_id=?,nom=?,superficie=?,sol=?,culture=? WHERE id=?',[$farm,$name,$size,$soil,$crop,$id]);
                }
                if ($operation==='create') $id=(int)db()->lastInsertId();
            }
            db()->commit();
            return ['ok'=>true,'id'=>$id];
        } catch (\Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            throw $e;
        }
    }
}
