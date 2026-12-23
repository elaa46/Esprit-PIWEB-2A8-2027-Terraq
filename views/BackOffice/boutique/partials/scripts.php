    <!-- ========== partials/scripts.php : scripts communs (étape 7) ========== -->
    <!-- un fichier externe (pas de <script> dans la page) : compatible avec l'en-tête Content-Security-Policy -->
    <script src="<?php echo ASSETS_URL; ?>js/admin.js?v=<?php echo filemtime(__DIR__ . '/../../../../assets/boutique/js/admin.js'); ?>"></script>
</body>
</html>
