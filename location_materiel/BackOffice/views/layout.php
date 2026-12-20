<?php /* Layout du BackOffice : parties communes (includes/) + page */ ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require __DIR__ . '/../includes/head.php'; ?></head>
<body>
<div class="back-shell">
  <?php require __DIR__ . '/../includes/sidebar.php'; ?>
  <div class="back-main">
    <main>
      <?php require __DIR__ . '/../includes/flash.php'; ?>
      <?php require __DIR__ . '/' . $page . '.php'; ?>
    </main>
  </div>
</div>
<?php require __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
