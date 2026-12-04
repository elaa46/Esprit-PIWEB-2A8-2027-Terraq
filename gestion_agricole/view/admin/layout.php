<?php
declare(strict_types=1);

/** Layout réservé au Back Office (administrateur). Les vues sont chargées via render(). */
function render(string $view, array $data=[], string $title='Back Office'): void
{
    $viewPath = __DIR__ . '/' . $view . '.php';
    if (!is_file($viewPath)) { renderError('Vue Back Office introuvable : ' . $view, 500); }
    extract($data, EXTR_SKIP);
    $pageTitle = $title;
    require __DIR__ . '/partials/header.php';
    require __DIR__ . '/partials/sidebar.php';
    echo '<main class="workspace"><div class="container">';
    require $viewPath;
    echo '</div>';
    require __DIR__ . '/partials/footer.php';
}
