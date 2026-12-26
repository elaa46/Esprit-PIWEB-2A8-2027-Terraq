<?php
declare(strict_types=1);
namespace App\Models;

final class Blog
{
    public static function types(): array
    {
        return query('SELECT t.id,t.nom,t.description,COUNT(a.id) AS nombre_articles FROM types_articles t LEFT JOIN articles a ON a.type_id=t.id AND a.publie=1 GROUP BY t.id,t.nom,t.description ORDER BY t.nom')->fetchAll();
    }

    public static function articles(bool $admin=false, ?int $type=null, string $search='', ?int $owner=null): array
    {
        $clauses=[]; $params=[];
        if (!$admin) $clauses[]='a.publie=1';
        if ($type !== null) { $clauses[]='a.type_id=?'; $params[]=$type; }
        if ($owner !== null) { $clauses[]='a.utilisateur_id=?'; $params[]=$owner; }
        if ($search !== '') {
            $clauses[]='(a.titre LIKE ? OR u.nom LIKE ?)';
            $term='%'.str_replace(['%','_'],['\\%','\\_'],$search).'%';
            $params[]=$term; $params[]=$term;
        }
        $where=$clauses ? ' WHERE '.implode(' AND ',$clauses) : '';
        return query('SELECT a.id,a.utilisateur_id,a.type_id,a.titre,a.contenu,a.image_url,a.video_url,a.publie,a.cree_le,a.modifie_le,t.nom AS type_nom,COALESCE(u.nom,\'Équipe TERRAQ\') AS auteur,(SELECT COUNT(*) FROM likes_articles l WHERE l.article_id=a.id) AS likes_count,(SELECT COUNT(*) FROM commentaires_articles c WHERE c.article_id=a.id) AS comments_count FROM articles a INNER JOIN types_articles t ON t.id=a.type_id LEFT JOIN utilisateurs u ON u.id=a.utilisateur_id'.$where.' ORDER BY a.cree_le DESC, a.id DESC LIMIT 200',$params)->fetchAll();
    }

    private static function text(array $data, string $field): string
    {
        $value = array_key_exists($field, $data) ? $data[$field] : '';
        if (!is_string($value)) {
            throw new \DomainException('Champ texte invalide : '.$field.'.');
        }

        return trim($value);
    }

    public static function typeSave(array $d, ?int $id): int
    {
        // POO : on remplit un objet TypeArticle, puis on lit ses valeurs avec les getters
        $t=new TypeArticle(); $t->setId($id); $t->setNom(self::text($d,'nom')); $t->setDescription(self::text($d,'description'));
        $name=$t->getNom(); $description=$t->getDescription();
        if (mb_strlen($name)<2 || mb_strlen($name)>80 || mb_strlen($description)>255) throw new \DomainException('Nom de type ou description invalide.');
        if ($id) {
            query('UPDATE types_articles SET nom=?,description=? WHERE id=?',[$t->getNom(),$t->getDescription(),$id]);
            if (!query('SELECT id FROM types_articles WHERE id=?',[$id])->fetch()) throw new \DomainException('Type introuvable.');
            return $id;
        }
        query('INSERT INTO types_articles(nom,description) VALUES(?,?)',[$t->getNom(),$t->getDescription()]);
        return (int)db()->lastInsertId();
    }
    public static function typeDelete(int $id): void
    {
        if ((int)query('SELECT COUNT(*) FROM articles WHERE type_id=?',[$id])->fetchColumn()>0) throw new \DomainException('Ce type contient des articles. Déplacez-les avant de le supprimer.');
        if (!query('DELETE FROM types_articles WHERE id=?',[$id])->rowCount()) throw new \DomainException('Type introuvable.');
    }

    private static function media(mixed $url, string $kind): string
    {
        if ($url===null || $url==='') return '';
        if (!is_string($url) || !preg_match('~^/media/[a-f0-9]{32}\\.(?:'.($kind==='image'?'jpg|png|webp':'mp4|webm').')$~D',$url)) {
            throw new \DomainException('Fichier '.($kind==='image'?'image':'vidéo').' non valide. Utilisez le bouton de téléchargement.');
        }
        return $url;
    }

    public static function articleSave(array $d, ?int $id, int $actor, bool $admin): int
    {
        $title=self::text($d,'titre'); $body=self::text($d,'contenu');
        $type=filter_var($d['type_id']??null,FILTER_VALIDATE_INT);
        $published=($d['publie']??false)===true ? 1 : 0;
        $image=self::media($d['image_url']??'','image');
        $video=self::media($d['video_url']??'','video');
        if (mb_strlen($title)<5 || mb_strlen($title)>160) throw new \DomainException('Titre : 5 à 160 caractères.');
        if (mb_strlen($body)<20 || mb_strlen($body)>20000) throw new \DomainException('Texte : 20 à 20000 caractères.');
        if (!$type || !query('SELECT id FROM types_articles WHERE id=?',[$type])->fetch()) throw new \DomainException('Choisissez un type existant.');
        // POO : l'article validé est rangé dans un objet Article, la requête lit ses getters
        $a=new Article(); $a->setId($id); $a->setAuteurId($actor); $a->setTypeId((int)$type); $a->setTitre($title);
        $a->setContenu($body); $a->setImageUrl($image); $a->setVideoUrl($video); $a->setPublie($published===1);
        if ($id) {
            $existing=query('SELECT utilisateur_id FROM articles WHERE id=?',[$id])->fetch();
            if (!$existing) throw new \DomainException('Article introuvable.');
            if (!$admin && (int)$existing['utilisateur_id']!==$actor) throw new \DomainException('Vous ne pouvez modifier que vos articles.');
            query('UPDATE articles SET type_id=?,titre=?,contenu=?,image_url=?,video_url=?,publie=? WHERE id=?',
                [$a->getTypeId(),$a->getTitre(),$a->getContenu(),$a->getImageUrl(),$a->getVideoUrl(),(int)$a->isPublie(),$id]);
            return $id;
        }
        query('INSERT INTO articles(utilisateur_id,type_id,titre,contenu,image_url,video_url,publie) VALUES(?,?,?,?,?,?,?)',
            [$a->getAuteurId(),$a->getTypeId(),$a->getTitre(),$a->getContenu(),$a->getImageUrl(),$a->getVideoUrl(),(int)$a->isPublie()]);
        return (int)db()->lastInsertId();
    }
    public static function articleDelete(int $id, int $actor, bool $admin): void
    {
        $old=query('SELECT utilisateur_id FROM articles WHERE id=?',[$id])->fetch();
        if (!$old) throw new \DomainException('Article introuvable.');
        if (!$admin && (int)$old['utilisateur_id']!==$actor) throw new \DomainException('Suppression non autorisée.');
        query('DELETE FROM articles WHERE id=?',[$id]);
    }
}
