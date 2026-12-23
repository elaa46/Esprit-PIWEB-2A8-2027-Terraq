<?php
// =========================================================
// helpers.php : petites fonctions utilisées par la sidebar et les vues du BackOffice
// =========================================================

// Renvoie "active" si le lien correspond à la page courante (lien surligné dans la sidebar)
function isActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';                    // classe CSS ou rien
}

// Construit un lien vers une page du BackOffice : url('produits', ['q' => 'miel'])
function url($page, $params = [])
{
    $adresse = 'index.php?page=' . $page;
    foreach ($params as $nom => $valeur) {
        $adresse .= '&' . $nom . '=' . urlencode($valeur);            // urlencode protège les accents et les espaces
    }
    return $adresse;
}

// Affiche le message d'erreur d'un champ de formulaire (s'il existe)
function erreurChamp($champ, $erreurs)
{
    if (empty($erreurs[$champ])) {                                    // pas d'erreur pour ce champ
        return '';                                                    // rien à afficher
    }
    return '<p class="field-error">' . e($erreurs[$champ]) . '</p>';  // message échappé (XSS)
}

?>
