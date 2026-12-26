<?php
declare(strict_types=1);

// =========================================================
// config/blog.php : réglages du module Blog (Type d'article → Article)
// =========================================================
require_once __DIR__ . '/config.php';                    // partie commune : base, compte et session TERRAQ
ouvrirModule('blog', 'terraq');                          // adresses, base, en-têtes de sécurité
require_once __DIR__ . '/blog/bootstrap.php';            // fonctions du module + chargement automatique des classes

// Le chemin demandé après index.php : « index.php/api/blog » → « /api/blog » (vide pour une page)
function cheminApi(): string
{
    return (string) ($_SERVER['PATH_INFO'] ?? '');
}
