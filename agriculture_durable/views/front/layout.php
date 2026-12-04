<?php /* Layout du FrontOffice : assemble les parties communes de views/includes/ autour du contenu de la page */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php $cssZone = 'front'; require __DIR__ . '/../includes/head.php'; ?>
</head>
<body>
  <?php require __DIR__ . '/../includes/navbar.php'; ?>
  <main class="main-front">
    <div class="container">
      <?php require __DIR__ . '/../includes/flash.php'; ?>
      <?= $content ?>
    </div>
  </main>
  <footer><strong>TERRAQ</strong> · Cultiver intelligemment. Préserver durablement.</footer>
  <?php require __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
