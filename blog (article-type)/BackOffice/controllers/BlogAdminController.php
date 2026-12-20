<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\Blog;

/** BackOffice du blog : tous les articles (publiés et brouillons) et tous les types. */
final class BlogAdminController
{
    public static function administration(array $ctx): void
    {
        send(200,['types'=>Blog::types(),'articles'=>Blog::articles(true)]);
    }
}
