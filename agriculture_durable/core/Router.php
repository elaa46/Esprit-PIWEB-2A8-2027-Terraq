<?php
/** Routeur : index.php?c=<controleur>&a=<action> */
class Router
{
    private const ROUTES = [
        'front' => ['auth' => 'AuthController', 'pratique' => 'PratiqueController', 'exploitation' => 'ExploitationController'],
        'back'  => ['auth' => 'AuthController', 'dashboard' => 'DashboardController', 'pratique' => 'PratiqueController', 'exploitation' => 'ExploitationController'],
    ];

    public static function dispatch(string $area): void
    {
        $c = $_GET['c'] ?? ($area === 'back' ? 'dashboard' : 'pratique');
        $a = $_GET['a'] ?? 'index';
        $class = self::ROUTES[$area][$c] ?? null;

        if (!$class || !preg_match('/^[a-z]+$/', $a)) { self::notFound(); return; }

        // Accès protégé : connexion commune + rôle (FrontOffice : ADMIN, AGRICULTEUR, CONSEILLER ; BackOffice : ADMIN)
        if ($c !== 'auth') {
            Auth::requireArea($area);
        }

        // Protection CSRF : tout formulaire POST doit renvoyer le jeton de la session
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $c !== 'auth' && !Auth::verifyCsrf()) {
            http_response_code(403);
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Formulaire expiré (jeton de sécurité invalide). Réessayez.'];
            header('Location: ' . url($area, $c));
            exit;
        }

        try {
            $ctrl = new $class($area);
            if (!method_exists($ctrl, $a) || !(new ReflectionMethod($ctrl, $a))->isPublic()) { self::notFound(); return; }
            $ctrl->$a();
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<h1>Erreur base de données</h1><p>Vérifiez que MySQL est démarré, que le script SQL a été exécuté et que config/config.php est correct.</p>';
            if (DEBUG) echo '<pre>' . e($ex->getMessage()) . '</pre>';
        }
    }

    private static function notFound(): void
    {
        http_response_code(404);
        echo '<h1>404 - Page introuvable</h1><p><a href="' . e(BASE_URL) . '/">Retour à l\'accueil</a></p>';
    }
}
