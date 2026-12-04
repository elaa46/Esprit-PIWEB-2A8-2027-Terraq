<?php
/** Contrôleur de base : rendu des vues, redirections, messages flash */
abstract class Controller
{
    protected string $area; // 'front' ou 'back'

    public function __construct(string $area) { $this->area = $area; }

    protected function render(string $view, array $data = [], bool $withLayout = true): void
    {
        $area = $this->area;
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . "/views/$view.php";
        $content = ob_get_clean();
        if ($withLayout) { require BASE_PATH . "/views/$area/layout.php"; }
        else { echo $content; }
    }

    protected function redirect(string $url): void { header('Location: ' . $url); exit; }

    protected function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

    protected function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

    protected function requirePost(string $fallbackUrl): void { if (!$this->isPost()) $this->redirect($fallbackUrl); }

    /** Les écritures sur certaines entités sont réservées au Back Office */
    protected function requireBack(): void
    {
        if ($this->area !== 'back') {
            $this->flash('error', 'Action réservée au Back Office.');
            $this->redirect(url('front', 'pratique'));
        }
    }

    protected function id(): int { return (int)($_GET['id'] ?? 0); }
}
