<?php
// =========================================================
// 403.php : accès refusé (connecté mais sans le rôle demandé)
// Affichée par AuthBoutiqueController::requireRole() ; chemins en __DIR__ car
// la page peut être appelée depuis le BackOffice
// =========================================================
require_once __DIR__ . '/../../../config/boutique.php';                           // fonctions utiles
require_once __DIR__ . '/includes/icons.php';                         // icônes
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/AuthBoutiqueController.php';          // navbar

http_response_code(403);                                              // code HTTP "interdit"
$pageTitle = "Accès refusé";                                          // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require __DIR__ . '/includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require __DIR__ . '/includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="auth-wrap"> <!-- contenu principal de la page -->
    <section class="auth-card fade-in"> <!-- section « auth-card » -->
        <span class="eyebrow"><?php echo icon('shield', 16); ?> Erreur 403</span> <!-- élément « eyebrow » -->
        <h1>Accès refusé</h1> <!-- titre principal -->
        <p class="muted">Votre compte n'a pas le rôle nécessaire. L'administration est réservée aux administrateurs.</p> <!-- texte secondaire -->
        <p style="margin-top:20px"> <!-- paragraphe -->
            <a href="<?php echo FO_URL; ?>home.php" class="btn btn-primary"><?php echo icon('home', 16); ?> Retour à la boutique</a> <!-- lien -->
            <a href="<?php echo FO_URL; ?>deconnexion.php" class="btn btn-ghost">Changer de compte</a> <!-- lien -->
        </p>
    </section> <!-- fin de section -->
</main> <!-- fin de main -->

<?php require __DIR__ . '/includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require __DIR__ . '/includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
