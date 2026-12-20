<?php /* includes/head.php : contenu commun du <head> (atelier Intégration Template, étape 3) */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($titre) ?> · TERRAQ Récoltes</title>
<link rel="stylesheet" href="<?= asset('css/registre.css') ?>">
<?php terraqHead('registre_recoltes'); ?> <!-- intégration : polices + design commun TERRAQ -->
