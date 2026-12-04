<?php
// =========================================================
// index.php (racine) : PORTAIL TERRAQ
// Page d'accueil commune qui relie les 8 modules de l'équipe.
// Chaque module garde son propre MVC ; ce portail ne fait qu'afficher les liens.
// =========================================================
require_once __DIR__ . '/assets/terraq.php';

// icône, nom, description, entités liées par jointure, auteur, lien FrontOffice, lien BackOffice
$modules = [
    ['🌾', 'Gestion des exploitations', 'Les exploitations d\'un agriculteur et leurs parcelles : surface, culture, type de sol, statistiques et conseils.', 'Exploitation (1) → Parcelle (N)', 'rayenchihaoui7', 'gestion_agricole/', 'gestion_agricole/'],
    ['🌱', 'Pratiques durables', 'Les actions écologiques de chaque exploitation, avec un score de durabilité et les actions en retard.', 'Exploitation (1) → Pratique (N)', 'mohamedaliselmi959', 'agriculture_durable/', 'agriculture_durable/admin.php'],
    ['🧺', 'Registre des récoltes', 'Le carnet de récoltes de l\'agriculteur : culture, parcelle, date et poids, classés par catégorie.', 'Catégorie (1) → Récolte (N)', 'à compléter', 'registre_recoltes/', 'registre_recoltes/controllers/index.php?page=admin'],
    ['🚜', 'Location de matériel', 'Tracteurs, drones et équipements loués : période, quantité et statut de chaque location.', 'Produit (1) → Location (N)', 'à compléter', 'location_materiel/', ''],
    ['🥕', 'Catalogue', 'Les produits agricoles tunisiens classés par catégorie, avec leur saison et leur origine. Favoris.', 'Catégorie (1) → Produit (N)', 'rayen20007', 'produit_et_categorie/', 'produit_et_categorie/BackOffice/index.php'],
    ['🛒', 'Boutique', 'Panier, commandes et ventes des fermes, avec suivi de livraison et export Excel des ventes.', 'Commande (1) → Vente (N)', 'elaa46 (Ala Ben Salah)', 'vente_et_ecommerce/', 'vente_et_ecommerce/BackOffice/index.php'],
    ['👤', 'Utilisateurs', 'Comptes, rôles et permissions de la plateforme, avec journal de sécurité.', 'Rôle (1) → Utilisateur (N)', 'à compléter', 'gestion_utilisateurs/', 'gestion_utilisateurs/BackOffice/index.php'],
    ['📰', 'Blog', 'Articles agricoles avec images et vidéos, likes et commentaires, assistant IA.', 'Type (1) → Article (N)', 'Narto7', 'http://127.0.0.1:3081/', 'http://127.0.0.1:3081/index.html#compte'],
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
                <span class="portail-auteur">Réalisé par : <?php echo htmlspecialchars($m[4]); ?></span>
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
        <strong>Blog :</strong> il tourne sur son propre petit serveur PHP. Avant de l'ouvrir, double-cliquez sur
        <code>blog (article-type)/Demarrer-TERRAQ-PHP.cmd</code> et laissez la fenêtre ouverte.
        <strong>Bases de données :</strong> importez une seule fois <code>database/terraq_integration.sql</code> dans phpMyAdmin.
    </p>
</main>

<footer class="portail-footer">TERRAQ · Esprit School of Engineering · Projet Technologies Web 2A8 · 2026-2027</footer>
</body>
</html>
