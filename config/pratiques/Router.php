<?php
/** Routeur : index.php?c=<controleur>&a=<action> */
class Router
{
    // Mêmes pages des deux côtés ; seule la page de départ change (accueil / tableau de bord)
    private const COMMUNES = [
        'auth' => 'AuthPratiquesController', 'pratique' => 'PratiqueController',
        'exploitation' => 'ExploitationDurableController', 'recommandation' => 'RecommandationController',
    ];
    private const ROUTES = [
        'front' => self::COMMUNES + ['accueil' => 'AccueilPratiquesController'],
        'back'  => self::COMMUNES + ['dashboard' => 'DashboardPratiquesController'],
    ];
    // Actions autorisées : toute autre valeur donne une page 404
    private const ACTIONS = [
        'auth' => ['login', 'logout'],
        'accueil' => ['index'],
        'dashboard' => ['index'],
        'pratique' => ['index', 'show', 'create', 'store', 'edit', 'update', 'delete'],
        'exploitation' => ['index', 'show', 'create', 'store', 'edit', 'update', 'delete'],
        'recommandation' => ['index', 'generate', 'plan'],
    ];

    public static function dispatch(string $area): void
    {
        $c = $_GET['c'] ?? ($area === 'back' ? 'dashboard' : 'accueil');
        $a = $_GET['a'] ?? 'index';
        if (!is_string($c) || !is_string($a)) { self::notFound(); return; }
        $class = self::ROUTES[$area][$c] ?? null;
        if (!$class || !in_array($a, self::ACTIONS[$c], true)) { self::notFound(); return; }

        // Accès protégé : connexion commune + rôle (FrontOffice : ADMIN, AGRICULTEUR, CONSEILLER ; BackOffice : ADMIN)
        if ($c !== 'auth') {
            Auth::requireArea($area);
        }

        // Protection CSRF : tout formulaire POST doit renvoyer le jeton de la session
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $c !== 'auth' && !Auth::verifyCsrf()) {
            flash('Formulaire expiré (jeton de sécurité invalide). Réessayez.', 'error');
            header('Location: ' . url($area, $c));
            exit;
        }

        try {
            $ctrl = new $class($area);
            $ctrl->$a();
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<h1>Erreur base de données</h1><p>Vérifiez que MySQL est démarré, que le script SQL a été exécuté dans phpMyAdmin (database/pratiques.sql).</p>';
            error_log($ex->getMessage()); // le détail va dans le journal PHP, pas à l'écran
        }
    }

    private static function notFound(): void
    {
        http_response_code(404);
        echo '<h1>404 - Page introuvable</h1><p><a href="' . e(entry('front')) . '">Retour à l\'accueil</a></p>';
    }
}
