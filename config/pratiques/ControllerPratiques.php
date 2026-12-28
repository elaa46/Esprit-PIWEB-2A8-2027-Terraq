<?php
/** Contrôleur de base : rendu des vues, redirections, messages flash */
abstract class ControllerPratiques
{
    protected string $area; // 'front' ou 'back'

    public function __construct(string $area) { $this->area = $area; }

    protected function render(string $view, array $data = [], bool $withLayout = true): void
    {
        $area = $this->area;
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->vue($view);
        $content = ob_get_clean();
        if ($withLayout) { require $this->vue('layout'); }
        else { echo $content; }
    }

    /** Fichier d'une vue : le BackOffice prend sa propre vue si elle existe, sinon la vue partagée du FrontOffice */
    protected function vue(string $view): string
    {
        $back = PROJET . "/views/BackOffice/pratiques/$view.php";
        return $this->area === 'back' && is_file($back) ? $back : PROJET . "/views/FrontOffice/pratiques/$view.php";
    }

    protected function redirect(string $url): void { header('Location: ' . $url); exit; }

    protected function flash(string $type, string $msg): void { flash($msg, $type); } // message commun à tout TERRAQ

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

    protected function id(): int { return input_id($_GET, 'id'); }
}
