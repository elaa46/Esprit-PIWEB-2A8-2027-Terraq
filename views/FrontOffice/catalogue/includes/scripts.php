<!-- ========== includes/scripts.php : scripts JS communs (Étape 7 de l'atelier) ========== -->
<!-- ?v= change quand le fichier change : le navigateur recharge la nouvelle version -->
<script src="<?php echo ASSETS_URL; ?>js/validation.js?v=<?php echo filemtime(__DIR__ . '/../../../../assets/catalogue/js/validation.js'); ?>"></script> <!-- contrôle de saisie des formulaires -->
<script src="<?php echo ASSETS_URL; ?>js/main.js?v=<?php echo filemtime(__DIR__ . '/../../../../assets/catalogue/js/main.js'); ?>"></script> <!-- animations et interactions -->
