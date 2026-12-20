<?php
// =========================================================
// index.php (racine) : PORTAIL TERRAQ
// Page d'accueil commune qui relie les 8 modules de l'équipe.
// Chaque module garde son propre MVC ; ce portail ne fait qu'afficher les liens.
// =========================================================
require_once __DIR__ . '/assets/terraq_compte.php';
terraqDemarrerSession(); // session commune (pour afficher le compte connecté dans la barre)

// icône, nom, description, entités liées par jointure, auteur, lien FrontOffice, lien BackOffice
$modules = [
    ['🌾', 'Gestion des exploitations', 'Les exploitations d\'un agriculteur et leurs parcelles : surface, culture, type de sol, statistiques et conseils.', 'Exploitation (1) → Parcelle (N)', 'Rayen Chihaoui', 'gestion_agricole/', 'gestion_agricole/', 'Agriculteur · Admin'],
    ['🌱', 'Pratiques durables', 'Les actions écologiques de chaque exploitation, avec un score de durabilité et les actions en retard.', 'Exploitation (1) → Pratique (N)', 'Mohamed Ali Selmi', 'agriculture_durable/', 'agriculture_durable/admin.php', 'Agriculteur · Conseiller · Admin'],
    ['🧺', 'Registre des récoltes', 'Le carnet de récoltes de l\'agriculteur : culture, parcelle, date et poids, avec le bilan par catégorie.', 'Catégorie (1) → Récolte (N)', 'Ahmed Mhadhbi', 'registre_recoltes/', 'registre_recoltes/index.php?page=admin', 'Agriculteur · Admin'],
    ['🚜', 'Location de matériel', 'Tracteurs, drones et équipements à louer : disponibilité sur la période et montant calculé automatiquement.', 'Matériel (1) → Location (N)', 'Amen Lachiheb', 'location_materiel/', 'location_materiel/admin.php', 'Agriculteur · Client · Admin'],
    ['🥕', 'Catalogue', 'Les produits agricoles tunisiens classés par catégorie, avec leur saison et leur origine. Favoris.', 'Catégorie (1) → Produit (N)', 'rayen20007', 'produit_et_categorie/', 'produit_et_categorie/BackOffice/index.php', 'Tous · Admin'],
    ['🛒', 'Boutique', 'Panier, commandes et ventes des fermes, avec suivi de livraison et export Excel des ventes.', 'Commande (1) → Vente (N)', 'elaa46 (Ala Ben Salah)', 'vente_et_ecommerce/', 'vente_et_ecommerce/BackOffice/index.php', 'Tous · Admin'],
    ['👤', 'Utilisateurs', 'LE compte commun de TERRAQ : inscription, connexion, rôles et permissions, journal de sécurité.', 'Rôle (1) → Utilisateur (N)', 'à compléter', 'gestion_utilisateurs/', 'gestion_utilisateurs/BackOffice/index.php', 'Tous · Admin · Modérateur'],
    ['📰', 'Blog', 'Articles agricoles avec images et vidéos, likes et commentaires.', 'Type (1) → Article (N)', 'Narto7', 'blog%20%28article-type%29/', 'blog%20%28article-type%29/BackOffice/index.php', 'Tous · Admin'],
];

// adresse complète d'un lien (le blog a déjà une adresse complète)
function lien($chemin)
{
    return strpos($chemin, 'http') === 0 ? $chemin : terraqUrl($chemin);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TERRAQ · Plateforme agricole</title>
    <?php terraqHead('portail'); ?>
</head>
<body class="portail">
<?php terraqBarre('portail'); ?>

<header class="portail-hero">
    <div>
        <span class="portail-eyebrow">Esprit · PIWEB 2A8 · 2026-2027</span>
        <h1>Une seule plateforme pour <em>toute la ferme</em>.</h1>
        <p class="portail-intro">TERRAQ réunit les modules de l'équipe : exploitations, pratiques durables, récoltes, location de matériel, catalogue, boutique, utilisateurs et blog. Choisissez un module pour commencer.</p>
    </div>
    <div class="portail-chiffres">
        <div class="portail-chiffre"><b><?php echo count($modules); ?></b><span>modules intégrés</span></div>
        <div class="portail-chiffre"><b><?php echo count($modules) * 2; ?></b><span>entités liées par jointure</span></div>
    </div>
</header>

<main class="portail-section">
    <h2>Les modules</h2>
    <div class="portail-grille">
        <?php foreach ($modules as $m): ?>
            <article class="portail-carte">
                <span class="portail-icone" aria-hidden="true"><?php echo $m[0]; ?></span>
                <h3><?php echo htmlspecialchars($m[1]); ?></h3>
                <p><?php echo htmlspecialchars($m[2]); ?></p>
                <span class="portail-entites"><?php echo htmlspecialchars($m[3]); ?></span>
                <span class="portail-auteur">Réalisé par : <?php echo htmlspecialchars($m[4]); ?> · Accès : <?php echo htmlspecialchars($m[7]); ?></span>
                <div class="portail-actions">
                    <a class="portail-btn" href="<?php echo htmlspecialchars(lien($m[5])); ?>">FrontOffice</a>
                    <?php if ($m[6] !== ''): ?>
                        <a class="portail-btn portail-btn--clair" href="<?php echo htmlspecialchars(lien($m[6])); ?>">BackOffice</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <p class="portail-note">
        <strong>Un seul compte pour tout TERRAQ :</strong> connectez-vous une fois (bouton « Connexion » en haut) et vous êtes connecté dans tous les modules.
        Chaque BackOffice est réservé au rôle <strong>Administrateur</strong>.
        Comptes de démonstration (mot de passe <code>Terraq@2026</code>) : <code>admin@terraq.tn</code> (Administrateur),
        <code>salma@terraq.tn</code> (Agriculteur), <code>mariem@mail.tn</code> (Client), <code>bacem@terraq.tn</code> (Conseiller).
        <strong>Bases de données :</strong> importez une seule fois <code>database/terraq_integration.sql</code> dans phpMyAdmin.
    </p>
</main>

<footer class="portail-footer">TERRAQ · Esprit School of Engineering · Projet Technologies Web 2A8 · 2026-2027</footer>
</body>
</html>
