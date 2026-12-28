<?php /* Layout du BackOffice : assemble le menu du BackOffice et les parties communes de views/FrontOffice/pratiques/includes/ autour du contenu de la page */ ?>
<?php $communs = PROJET . '/views/FrontOffice/pratiques/includes'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php $cssZone = 'back'; require $communs . '/head.php'; ?>
</head>
<body class="back">
  <div class="admin-wrapper">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-main">
      <main class="container">
        <?php require $communs . '/flash.php'; ?>
        <?= $content ?>
      </main>
      <footer><strong>TERRAQ</strong> · Back Office</footer>
    </div>
  </div>
  <?php require $communs . '/scripts.php'; ?>
</body>
</html>
