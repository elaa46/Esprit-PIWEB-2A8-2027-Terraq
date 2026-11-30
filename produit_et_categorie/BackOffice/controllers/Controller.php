<?php

// Contrôleur de base : tous les contrôleurs du BackOffice héritent de cette classe
abstract class Controller
{
    // Clé de la page courante (utilisée par la sidebar pour le lien actif)
    protected $page = 'dashboard';

    // Titre affiché dans l'onglet <title>
    protected $title = 'TERRAQ Admin';

    // Toutes les pages sont protégées sauf la connexion
    protected $public = false;

    public function __construct()
    {
        if (!$this->public && empty($_SESSION['admin'])) {
            rediriger('index.php?page=signin');
        }
    }

    /**
     * Affiche une vue de contenu (views/pages/{$view}.php) à l'intérieur du layout commun.
     * @param string $view   nom du fichier de vue (sans .php)
     * @param array  $data   variables à envoyer à la vue
     */
    protected function render($view, $data = [])
    {
        $content = $this->capture(__DIR__ . '/../views/pages/' . $view . '.php', $data);

        $title = $this->title;
        $currentPage = $this->page;

        require_once __DIR__ . '/../views/layout.php';
    }

    // Exécute un fichier PHP et récupère le HTML produit dans une variable
    protected function capture($fichier, $data)
    {
        extract($data);          // ['produits' => [...]] devient la variable $produits
        ob_start();              // on commence à "enregistrer" l'affichage
        require $fichier;
        return ob_get_clean();   // on récupère le HTML et on arrête l'enregistrement
    }

    // Redirige vers une autre page du BackOffice avec un message
    protected function retour($page, $message = null, $type = 'success', $params = [])
    {
        if ($message) {
            flash($message, $type);
        }
        rediriger(url($page, $params));
    }

    // Les actions qui modifient les données n'acceptent que POST
    protected function exigerPost($pageRetour)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->retour($pageRetour);
        }
    }
}

?>
