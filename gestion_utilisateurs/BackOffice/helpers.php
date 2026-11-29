<?php

// Petites fonctions utilisées par la sidebar et les vues du BackOffice

// Retourne "active" si le lien correspond à la page courante
function isActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';
}

// Construit un lien vers une page du BackOffice : url('utilisateurs', ['q' => 'ahmed'])
function url($page, $params = [])
{
    return 'index.php?' . http_build_query(array_merge(['page' => $page], $params));
}

?>
