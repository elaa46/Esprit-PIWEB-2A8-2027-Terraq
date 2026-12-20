<?php /* Layout du BackOffice : assemble les parties communes de views/includes/ autour du contenu de la page */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php $cssZone = 'back'; require __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="back">
  <div class="admin-wrapper">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="admin-main">
      <main class="container">
        <?php require __DIR__ . '/../includes/flash.php'; ?>
        <?= $content ?>
      </main>
      <footer><strong>TERRAQ</strong> · Back Office</footer>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
