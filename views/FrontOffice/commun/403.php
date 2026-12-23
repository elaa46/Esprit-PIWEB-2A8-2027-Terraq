<?php
// views/FrontOffice/commun/403.php : page « accès refusé » commune (affichée par terraqExigerRole)
require_once __DIR__ . '/../../../config/terraq_compte.php';
$compte = terraqCompte();
$noms = ['ADMIN' => 'Administrateur', 'MODERATEUR' => 'Modérateur', 'AGRICULTEUR' => 'Agriculteur', 'CLIENT' => 'Client', 'CONSEILLER' => 'Conseiller agricole'];
$autorises = array_map(function ($r) use ($noms) { return $noms[$r] ?? $r; }, $rolesAutorises ?? []);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accès refusé · TERRAQ</title>
    <?php terraqHead('portail'); ?>
</head>
<body class="portail">
<?php terraqBarre('portail'); ?>
<main class="portail-section" style="max-width:640px;padding-top:70px;text-align:center">
    <span class="portail-eyebrow">Erreur 403</span>
    <h1>Accès refusé</h1>
    <p class="portail-intro" style="margin:0 auto 22px">
        Votre rôle (<strong><?php echo htmlspecialchars($compte['nomRole'] ?? ''); ?></strong>) ne permet pas d'ouvrir cette page.
        <?php if ($autorises): ?>Elle est réservée au rôle : <strong><?php echo htmlspecialchars(implode(', ', $autorises)); ?></strong>.<?php endif; ?>
    </p>
    <div class="portail-actions" style="justify-content:center">
        <a class="portail-btn" href="<?php echo terraqUrl('index.php'); ?>">Retour au portail</a>
        <?php echo terraqFormDeconnexion('portail-btn portail-btn--clair', 'Changer de compte'); ?>
    </div>
</main>
</body>
</html>
