<?php
// Petits morceaux d'affichage réutilisés dans le FrontOffice et le BackOffice

// Photo de profil, ou initiales sur un rond de la couleur du rôle si pas de photo
function avatar($u, $classe = '')
{
    $nom = e($u['prenom'] . ' ' . $u['nom']);
    if (!empty($u['avatar'])) {
        return '<img class="avatar ' . $classe . '" src="' . AVATAR_URL . e($u['avatar']) . '" alt="' . $nom . '">';
    }
    $initiales = mb_strtoupper(mb_substr($u['prenom'], 0, 1) . mb_substr($u['nom'], 0, 1));
    return '<span class="avatar ' . $classe . '" style="--role: ' . e($u['couleurRole'] ?? '#15803D') . '" aria-label="' . $nom . '">' . e($initiales) . '</span>';
}

// Étiquette du rôle, dans la couleur du rôle
function badgeRole($nom, $couleur)
{
    return '<span class="role-pill" style="--role: ' . e($couleur) . '">' . e($nom) . '</span>';
}

function badgeStatut($statut)
{
    $classes = ['actif' => 'badge-ok', 'en_attente' => 'badge-wait', 'bloque' => 'badge-ko'];
    $libelles = UtilisateurController::statuts();
    return '<span class="badge ' . ($classes[$statut] ?? '') . '">' . e($libelles[$statut] ?? $statut) . '</span>';
}

// Message d'erreur sous un champ de formulaire
function erreurChamp($champ, $erreurs)
{
    return empty($erreurs[$champ]) ? '' : '<p class="field-error">' . e($erreurs[$champ]) . '</p>';
}

// Classe CSS "has-error" sur le groupe du champ
function classeErreur($champ, $erreurs)
{
    return empty($erreurs[$champ]) ? '' : 'has-error';
}

?>
