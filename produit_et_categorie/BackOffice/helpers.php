<?php

// Petites fonctions utilisées par la sidebar et les vues du BackOffice

// Retourne "active" si le lien correspond à la page courante
function isActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';
}

// Construit un lien vers une page du BackOffice : url('produits', ['q' => 'miel'])
function url($page, $params = [])
{
    $params = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($params);
}

// Affiche l'erreur d'un champ de formulaire (si elle existe)
function erreurChamp($champ, $erreurs)
{
    if (empty($erreurs[$champ])) {
        return '';
    }
    return '<p class="field-error">' . e($erreurs[$champ]) . '</p>';
}

?>
