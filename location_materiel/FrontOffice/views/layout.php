<?php /* Layout du FrontOffice : parties communes (includes/) + page */ ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require __DIR__ . '/../includes/head.php'; ?></head>
<body>
<?php require __DIR__ . '/../includes/navbar.php'; ?>
<main>
  <?php require __DIR__ . '/../includes/flash.php'; ?>
  <?php require __DIR__ . '/' . $page . '.php'; ?>
</main>
<?php require __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
