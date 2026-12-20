<?php
/* includes/head.php : contenu commun du <head> (atelier Intégration Template, étape 3)
   La page appelante définit $pageTitle et $cssZone ('front' ou 'back'). */
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> - TERRAQ<?= ($cssZone ?? 'front') === 'back' ? ' Admin' : '' ?></title>
<link rel="stylesheet" href="<?= asset('css/variables.css') ?>">
<link rel="stylesheet" href="<?= asset('css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('css/' . (($cssZone ?? 'front') === 'back' ? 'back' : 'front') . '.css') ?>">
<?php terraqHead('agriculture_durable'); ?> <!-- intégration : polices + design commun TERRAQ -->
