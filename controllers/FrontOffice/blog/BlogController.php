<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\Blog;
use App\Core\{Audit, Authz};

final class BlogController
{
    public static function listing(array $ctx): void
    {
        $type=filter_var($ctx['query']['type_id']??null,FILTER_VALIDATE_INT);
        $search=$ctx['query']['q']??'';
        if (!is_string($search)) send(422,['error'=>'Recherche invalide.']);
        $search=trim($search);
        if (mb_strlen($search)>100) send(422,['error'=>'Recherche trop longue.']);
        send(200,['types'=>Blog::types(),'articles'=>Blog::articles(false,$type?:null,$search)]);
    }
    public static function mine(array $ctx): void
    {
        send(200,['articles'=>Blog::articles(true,null,'',(int)$ctx['user']['id'])]);
    }
    public static function mutate(array $ctx): void
    {
        try {
            $d=$ctx['data']; $entity=$d['entity']??''; $action=$d['action']??'';
            if (!in_array($entity,['article','type'],true) || !in_array($action,['create','update','delete'],true)) throw new \DomainException('Opération invalide.');
            $id=filter_var($d['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if ($action!=='create' && !$id) throw new \DomainException('Identifiant invalide.');
            $user=$ctx['user']; $admin=$user['role']==='administrateur';
            if ($entity==='type') {
                if (!$admin) send(403,['error'=>'Réservé aux administrateurs.']);
                if ($action==='delete') Blog::typeDelete($id);
                else $id=Blog::typeSave($d,$action==='update'?$id:null);
            } else {
                if (!in_array($user['role'],['agriculteur','administrateur'],true)) send(403,['error'=>'Publication réservée aux agriculteurs et administrateurs.']);
                if ($action==='delete') Blog::articleDelete($id,(int)$user['id'],$admin);
                else $id=Blog::articleSave($d,$action==='update'?$id:null,(int)$user['id'],$admin);
            }
            Audit::log('blog_'.$entity,$action.' #'.$id,(int)$user['id'],(string)$user['email']);
            send(200,['ok'=>true,'id'=>$id]);
        } catch (\DomainException $e) { send(422,['error'=>$e->getMessage()]); }
        catch (\PDOException $e) {
            if ((string)$e->getCode()==='23000') send(422,['error'=>'Nom de type déjà utilisé ou référence invalide.']);
            throw $e;
        }
    }
    // Envoi d'un média par le membre connecté (routes /api/blog/upload des deux espaces)
    public static function uploadMembre(): void
    {
        $uploadUser=Authz::decorate(currentUser());
        if ($uploadUser===null) send(401,['error'=>'Connectez-vous pour envoyer un média.']);
        if ($uploadUser['must_change_password']) send(403,['error'=>'Changez votre mot de passe avant de publier.']);
        self::upload($uploadUser);
    }
    public static function upload(array $user): void
    {
        if (!in_array($user['role'],['agriculteur','administrateur'],true)) send(403,['error'=>'Accès refusé.']);
        if (($_SERVER['HTTP_ORIGIN']??'')!==origin() || !\App\Core\Csrf::valid()) send(403,['error'=>'Jeton CSRF ou origine invalide.']);
        if (!str_starts_with((string)($_SERVER['CONTENT_TYPE']??''),'multipart/form-data')) send(415,['error'=>'Type de formulaire invalide.']);
        if (!isset($_FILES['media']) || !is_array($_FILES['media']) || is_array($_FILES['media']['name'])) send(422,['error'=>'Sélectionnez un fichier.']);
        $file=$_FILES['media'];
        if ($file['error']!==UPLOAD_ERR_OK) send(422,['error'=>'Téléchargement échoué. Vérifiez les limites PHP upload_max_filesize et post_max_size.']);
        $limit=25*1024*1024;
        if ($file['size']<1 || $file['size']>$limit || !is_uploaded_file($file['tmp_name'])) send(422,['error'=>'Fichier invalide ou supérieur à 25 Mo.']);
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed=['image/jpeg'=>['jpg','image',5*1024*1024],'image/png'=>['png','image',5*1024*1024],'image/webp'=>['webp','image',5*1024*1024],'video/mp4'=>['mp4','video',$limit],'video/webm'=>['webm','video',$limit]];
        if (!isset($allowed[$mime])) send(422,['error'=>'Formats autorisés : JPG, PNG, WebP, MP4, WebM.']);
        [$ext,$kind,$max]=$allowed[$mime];
        if ($file['size']>$max) send(422,['error'=>'Image limitée à 5 Mo, vidéo limitée à 25 Mo.']);
        $dir=dirname(__DIR__, 3).'/assets/blog/media';
        if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new \RuntimeException('Impossible de créer le dossier des médias.');
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new \RuntimeException('Échec du stockage du fichier.');
        send(200,['url'=>'/media/'.$name,'kind'=>$kind]);
    }
}
