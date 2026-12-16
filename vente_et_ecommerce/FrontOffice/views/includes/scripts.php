<!-- ========== includes/scripts.php : scripts JS communs (Étape 7 de l'atelier) ========== -->
<script src="<?php echo ASSETS_URL; ?>js/validation.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/validation.js'); ?>"></script> <!-- contrôle de saisie -->
<script src="<?php echo ASSETS_URL; ?>js/main.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/main.js'); ?>"></script> <!-- panier AJAX, animations -->
<script src="<?php echo ASSETS_URL; ?>js/paiement.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/paiement.js'); ?>"></script> <!-- page de paiement (ne fait rien sur les autres pages) -->
