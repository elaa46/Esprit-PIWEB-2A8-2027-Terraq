<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\BlogSocial;
use App\Core\Audit;

final class BlogSocialController
{
    public static function comments(array $ctx): void
    {
        $id=filter_var($ctx['query']['article_id']??null,FILTER_VALIDATE_INT);
        if (!$id) send(422,['error'=>'Identifiant d’article invalide.']);
        try { send(200,['comments'=>BlogSocial::comments((int)$id)]); }
        catch (\DomainException $e) { send(404,['error'=>$e->getMessage()]); }
    }
    public static function mine(array $ctx): void
    {
        send(200,['liked_ids'=>BlogSocial::likedArticles((int)$ctx['user']['id'])]);
    }
    public static function mutate(array $ctx): void
    {
        $d=$ctx['data'];
        $user=$ctx['user'];
        $action=$d['action']??'';
        $userId=(int)$user['id'];
        try {
            if ($action==='like') {
                $articleId=filter_var($d['article_id']??null,FILTER_VALIDATE_INT);
                if (!$articleId) throw new \DomainException('Article invalide.');
                send(200,BlogSocial::toggleLike((int)$articleId,$userId));
            }
            if ($action==='comment') {
                $articleId=filter_var($d['article_id']??null,FILTER_VALIDATE_INT);
                if (!$articleId) throw new \DomainException('Article invalide.');
                $id=BlogSocial::addComment((int)$articleId,$userId,$d['contenu']??null);
                send(200,['ok'=>true,'id'=>$id]);
            }
            if ($action==='delete_comment') {
                $id=filter_var($d['id']??null,FILTER_VALIDATE_INT);
                if (!$id) throw new \DomainException('Commentaire invalide.');
                BlogSocial::deleteComment((int)$id,$userId,$user['role']==='administrateur');
                Audit::log('delete_blog_comment','Comment #'.$id,$userId,(string)$user['email']);
                send(200,['ok'=>true]);
            }
            throw new \DomainException('Action inconnue.');
        } catch (\DomainException $e) {
            send(422,['error'=>$e->getMessage()]);
        }
    }
}
