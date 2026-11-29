    <!-- ========== partials/scripts.php : scripts communs (étape 7) ========== -->
    <!-- un fichier externe (pas de <script> dans la page) : compatible avec l'en-tête Content-Security-Policy -->
    <script src="views/assets/js/admin.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/admin.js'); ?>"></script>
</body>
</html>
