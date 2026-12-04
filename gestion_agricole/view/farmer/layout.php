<?php
declare(strict_types=1);

function renderFarmerView(string $view, array $data=[], string $title='Espace Agriculteur'): void
{
    $viewPath = __DIR__ . '/' . $view . '.php';
    if (!is_file($viewPath)) { renderError('Vue Front Office introuvable : ' . $view, 500); }
    extract($data, EXTR_SKIP);
    $pageTitle = $title;
    ?><!doctype html><html lang="fr"><head><?php require __DIR__ . '/../shared/head.php'; ?></head><body class="farmer-body">
    <?php require __DIR__ . '/../shared/spinner.php'; require __DIR__ . '/../shared/navbar.php'; ?>
    <main class="container workspace-front"><?php require $viewPath; ?></main>
    <?php require __DIR__ . '/../shared/footer.php'; require __DIR__ . '/../shared/scripts.php'; ?></body></html><?php
}
