<?php
declare(strict_types=1);
namespace App\Models;

final class BlogSocial
{
    public static function comments(int $articleId): array
    {
        if (!self::published($articleId)) throw new \DomainException('Article introuvable.');
        return query("SELECT c.id,c.article_id,c.utilisateur_id,u.nom AS auteur,c.contenu,c.cree_le
                      FROM commentaires_articles c INNER JOIN utilisateurs u ON u.id=c.utilisateur_id
                      WHERE c.article_id=? ORDER BY c.cree_le ASC,c.id ASC LIMIT 200",[$articleId])->fetchAll();
    }

    public static function likedArticles(int $userId): array
    {
        return array_map('intval',query('SELECT article_id FROM likes_articles WHERE utilisateur_id=?',[$userId])->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function published(int $id): bool
    {
        return (bool)query('SELECT 1 FROM articles WHERE id=? AND publie=1',[$id])->fetchColumn();
    }

    public static function toggleLike(int $articleId,int $userId): array
    {
        if (!self::published($articleId)) throw new \DomainException('Article non disponible.');
        // Une contrainte UNIQUE (article_id,utilisateur_id) interdit plusieurs likes.
        $liked=(bool)query('SELECT 1 FROM likes_articles WHERE article_id=? AND utilisateur_id=?',[$articleId,$userId])->fetchColumn();
        if ($liked) {
            query('DELETE FROM likes_articles WHERE article_id=? AND utilisateur_id=?',[$articleId,$userId]);
        } else {
            query('INSERT IGNORE INTO likes_articles(article_id,utilisateur_id) VALUES(?,?)',[$articleId,$userId]);
        }
        $count=(int)query('SELECT COUNT(*) FROM likes_articles WHERE article_id=?',[$articleId])->fetchColumn();
        return ['liked'=>!$liked,'likes_count'=>$count];
    }

    public static function addComment(int $articleId,int $userId,mixed $text): int
    {
        if (!self::published($articleId)) throw new \DomainException('Article non disponible.');
        if (!is_string($text)) throw new \DomainException('Commentaire invalide.');
        $text=trim($text);
        if (mb_strlen($text)<2 || mb_strlen($text)>1000) throw new \DomainException('Le commentaire doit contenir entre 2 et 1000 caractères.');
        query('INSERT INTO commentaires_articles(article_id,utilisateur_id,contenu) VALUES(?,?,?)',[$articleId,$userId,$text]);
        return (int)db()->lastInsertId();
    }

    public static function deleteComment(int $commentId,int $userId,bool $admin): void
    {
        $row=query('SELECT utilisateur_id FROM commentaires_articles WHERE id=?',[$commentId])->fetch();
        if (!$row) throw new \DomainException('Commentaire introuvable.');
        if (!$admin && (int)$row['utilisateur_id']!==$userId) throw new \DomainException('Vous ne pouvez supprimer que vos commentaires.');
        query('DELETE FROM commentaires_articles WHERE id=?',[$commentId]);
    }
}
