<?php

// Contrôleur de base : tous les contrôleurs du BackOffice héritent de cette classe.
// C'est ici que se fait le contrôle d'accès commun.
abstract class ControllerUtilisateurs
{
    // Clé de la page courante (lien actif dans la sidebar)
    protected $page = 'dashboard';  // attribut page

    // Titre de l'onglet
    protected $title = 'TERRAQ Admin';  // attribut title

    // Permission minimale pour ouvrir les pages de ce contrôleur
    protected $permission = 'dashboard.voir';  // attribut permission

    // true = page accessible sans être connecté (connexion)
    protected $public = false;

    public function __construct()
    {
        if ($this->public) {
            return;
        }
        // 1. Il faut être connecté
        if (!AuthController::estConnecte()) {
            if (empty($_SESSION['flash'])) {
                flash("Connectez-vous pour accéder à l'administration.", 'error');  // message affiché une seule fois sur la page suivante
            }
            rediriger(url('signin'));  // redirection vers une autre page
        }
        // 2. Le rôle doit donner accès à l'administration (sinon : page 403 du site public)
        if (!AuthController::utilisateur()['accesBackOffice']) {
            rediriger(FO_URL . '403.php');  // redirection vers une autre page
        }
        // 3. Il faut avoir la permission de ce contrôleur
        $this->exigerPermission($this->permission);  // vérifie que le rôle a cette permission
    }

    // Affiche la page 403 si l'utilisateur n'a pas la permission
    protected function exigerPermission($permission)
    {
        if (!AuthController::peut($permission)) {
            http_response_code(403);  // code HTTP 403
            $this->title = 'Accès refusé · TERRAQ Admin';  // on remplit l'attribut title
            $this->render('403', ['permission' => $permission]);  // on affiche la vue « 403 » dans le layout
            exit;  // on arrête le script
        }
    }

    /**
     * Affiche une vue de contenu (views/pages/{$view}.php) dans le layout commun.
     * @param string $view  nom du fichier de vue (sans .php)
     * @param array  $data  variables envoyées à la vue
     */
    protected function render($view, $data = [])
    {
        $content = $this->capture(__DIR__ . '/../../../views/BackOffice/utilisateurs/pages/' . $view . '.php', $data);
        $title = $this->title;  // titre de l'onglet
        $currentPage = $this->page;  // page courante (lien actif du menu)
        $moi = AuthController::utilisateur();
        require __DIR__ . '/../../../views/BackOffice/utilisateurs/layout.php';  // on charge le fichier layout.php
    }

    // Exécute une vue et récupère le HTML produit dans une variable
    protected function capture($fichier, $data)
    {
        extract($data);  // chaque clé du tableau devient une variable
        $moi = AuthController::utilisateur();
        ob_start();  // on commence à garder l'affichage en mémoire
        require $fichier;
        return ob_get_clean();  // on récupère le HTML gardé en mémoire
    }

    // Redirige vers une page du BackOffice avec un message
    protected function retour($page, $message = null, $type = 'success', $params = [])
    {
        if ($message) {
            flash($message, $type);  // message affiché une seule fois sur la page suivante
        }
        rediriger(url($page, $params));  // redirection vers une autre page
    }

    // Les actions qui modifient les données : POST obligatoire + jeton CSRF valide
    protected function exigerPost($pageRetour)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->retour($pageRetour);  // retour vers une autre page avec un message
        }
        Securite::exigerCsrf(url($pageRetour));  // contrôle du jeton CSRF
    }
}

?>
