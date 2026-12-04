<?php /* includes/head.php : contenu commun du <head> (atelier Intégration Template) */ ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> · TERRAQ Location</title>
<link rel="stylesheet" href="<?= asset('css/location.css') ?>">
<?php terraqHead('location_materiel'); ?> <!-- intégration : polices + design commun TERRAQ -->
