    <!-- fichiers externes (pas de code JavaScript dans la page) : compatible avec l'en-tête Content-Security-Policy -->
    <script src="<?php echo ASSETS_URL; ?>js/validation.js?v=<?php echo filemtime(__DIR__ . '/../../../../assets/boutique/js/validation.js'); ?>"></script>
    <script src="<?php echo ASSETS_URL; ?>js/admin.js?v=<?php echo filemtime(__DIR__ . '/../../../../assets/boutique/js/admin.js'); ?>"></script>
</body>
</html>
