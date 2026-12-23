<!-- ========== includes/head.php : contenu du <head> commun (Étape 3 de l'atelier) ========== -->
<meta charset="UTF-8"> <!-- encodage des accents -->
<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- affichage sur téléphone -->
<meta name="description" content="TERRAQ Boutique - produits agricoles tunisiens vendus directement par les agriculteurs."> <!-- résumé pour les moteurs de recherche -->

<!-- titre de l'onglet : $pageTitle est défini par la page appelante -->
<title><?php echo e($pageTitle ?? 'Boutique'); ?> · TERRAQ Boutique</title>

<!-- Google Web Fonts : Plus Jakarta Sans (titres) + DM Sans (texte) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">

<!-- feuille de style (dans views/assets/css comme dans l'atelier) ; ?v= force le rechargement après une modification -->
<link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css?v=<?php echo filemtime(__DIR__ . '/../../../../assets/boutique/css/style.css'); ?>"> <!-- élément de liste -->
<!-- favicon : petite feuille en SVG -->
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232F5D45' stroke-width='2.4' stroke-linecap='round'><path d='M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z'/><path d='M2 21c0-3 1.9-5.4 5.1-6'/></svg>">

<!-- Intégration : polices + design commun de tous les modules TERRAQ -->
<?php require_once __DIR__ . '/../../../../config/terraq.php'; terraqHead('boutique'); ?> <!-- intégration : design commun TERRAQ -->
