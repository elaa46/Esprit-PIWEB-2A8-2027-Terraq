<?php
// =========================================================
// index.php (racine) : PORTAIL TERRAQ
// Page d'accueil commune : une carte par module.
// Un module déposé dans views/FrontOffice/<module>/ s'active tout seul ; sinon sa carte affiche « À venir ».
// =========================================================
require_once __DIR__ . '/config/terraq_compte.php';
terraqDemarrerSession(); // session commune (pour afficher le compte connecté dans la barre)

// dossier du module => icône, nom, description, entités liées par jointure, auteur, accès
$modules = [
    'exploitations' => ['🌾', 'Gestion des exploitations', 'Les exploitations d\'un agriculteur et leurs parcelles : surface, culture, type de sol, statistiques et conseils.', 'Exploitation (1) → Parcelle (N)', 'Rayen Chihaoui', 'Agriculteur · Admin'],
    'pratiques' => ['🌱', 'Pratiques durables', 'Les actions écologiques de chaque exploitation, avec un score de durabilité et les actions en retard.', 'Exploitation (1) → Pratique (N)', 'Mohamed Ali Selmi', 'Agriculteur · Conseiller · Admin'],
    'recoltes' => ['🧺', 'Registre des récoltes', 'Le carnet de récoltes de l\'agriculteur : culture, parcelle, date et poids, avec le bilan par catégorie.', 'Catégorie (1) → Récolte (N)', 'Ahmed Mhadhbi', 'Agriculteur · Admin'],
    'location' => ['🚜', 'Location de matériel', 'Tracteurs, drones et équipements à louer : disponibilité sur la période et montant calculé automatiquement.', 'Matériel (1) → Location (N)', 'Amen Lachiheb', 'Agriculteur · Client · Admin'],
    'catalogue' => ['🥕', 'Catalogue', 'Les produits agricoles tunisiens classés par catégorie, avec leur saison et leur origine. Favoris.', 'Catégorie (1) → Produit (N)', 'rayen20007', 'Tous · Admin'],
    'boutique' => ['🛒', 'Boutique', 'Panier, commandes et ventes des fermes, avec suivi de livraison et export Excel des ventes.', 'Commande (1) → Vente (N)', 'elaa46 (Ala Ben Salah)', 'Tous · Admin'],
    'utilisateurs' => ['👤', 'Utilisateurs', 'LE compte commun de TERRAQ : inscription, connexion, rôles et permissions, journal de sécurité.', 'Rôle (1) → Utilisateur (N)', 'à compléter', 'Tous · Admin · Modérateur'],
    'blog' => ['📰', 'Blog', 'Articles agricoles avec images et vidéos, likes et commentaires.', 'Type (1) → Article (N)', 'Narto7', 'Tous · Admin'],
];

$installes = count(terraqModules()); // nombre de modules déjà déposés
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
        <div class="portail-chiffre"><b><?php echo $installes; ?>/<?php echo count($modules); ?></b><span>modules intégrés</span></div>
        <div class="portail-chiffre"><b><?php echo $installes * 2; ?></b><span>entités liées par jointure</span></div>
    </div>
</header>

<main class="portail-section">
    <h2>Les modules</h2>
    <div class="portail-grille">
        <?php foreach ($modules as $cle => $m): ?>
            <article class="portail-carte">
                <span class="portail-icone" aria-hidden="true"><?php echo $m[0]; ?></span>
                <h3><?php echo htmlspecialchars($m[1]); ?></h3>
                <p><?php echo htmlspecialchars($m[2]); ?></p>
                <span class="portail-entites"><?php echo htmlspecialchars($m[3]); ?></span>
                <span class="portail-auteur">Réalisé par : <?php echo htmlspecialchars($m[4]); ?> · Accès : <?php echo htmlspecialchars($m[5]); ?></span>
                <div class="portail-actions">
                    <?php if (terraqModuleInstalle($cle)): ?>
                        <a class="portail-btn" href="<?php echo htmlspecialchars(terraqUrl('views/FrontOffice/' . $cle . '/')); ?>">FrontOffice</a>
                    <?php else: ?>
                        <span class="portail-attente">À venir</span>
                    <?php endif; ?>
                    <?php if (terraqModuleInstalle($cle, 'BackOffice')): ?>
                        <a class="portail-btn portail-btn--clair" href="<?php echo htmlspecialchars(terraqUrl('views/BackOffice/' . $cle . '/index.php')); ?>">BackOffice</a>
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
        <strong>Bases de données :</strong> importez les fichiers du dossier <code>database/</code> dans phpMyAdmin (un fichier par module).
    </p>
</main>

<footer class="portail-footer">TERRAQ · Esprit School of Engineering · Projet Technologies Web 2A8 · 2026-2027</footer>
</body>
</html>
