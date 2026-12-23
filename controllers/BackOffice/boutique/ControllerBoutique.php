<?php
// =========================================================
// ControllerBoutique : contrôleur de base du BackOffice
// Tous les contrôleurs de l'administration héritent de cette classe.
// Il fait le lien entre la page (views/pages/...) et le layout commun.
// =========================================================

require_once __DIR__ . '/../../FrontOffice/boutique/AuthBoutiqueController.php'; // sessions, rôles et jeton CSRF

abstract class ControllerBoutique
{
    protected $page = 'dashboard';                                    // clé de la page courante (lien actif de la sidebar)
    protected $title = 'TERRAQ Admin';                                // titre affiché dans l'onglet <title>
    protected $public = false;                                        // true = page ouverte sans connexion (page de connexion)

    public function __construct()
    {
        if (!$this->public) {                                         // toutes les pages sont protégées, sauf la connexion
            AuthBoutiqueController::requireRole('admin', url('signin'));      // connecté ET rôle admin, vérifié à CHAQUE page
        }
    }

    /**
     * Affiche une vue de contenu (views/pages/{$view}.php) à l'intérieur du layout commun.
     * @param string $view  nom du fichier de vue (sans .php)
     * @param array  $data  variables à envoyer à la vue
     */
    protected function render($view, $data = [])
    {
        $content = $this->capture(__DIR__ . '/../../../views/BackOffice/boutique/pages/' . $view . '.php', $data); // HTML de la page, gardé dans $content
        $title = $this->title;                                        // titre pour le layout
        $currentPage = $this->page;                                   // page active pour la sidebar
        require_once __DIR__ . '/../../../views/BackOffice/boutique/layout.php';                // le layout assemble head + sidebar + header + $content + footer
    }

    // Exécute un fichier de vue et récupère le HTML produit dans une variable
    protected function capture($fichier, $data)
    {
        extract($data);                                               // ['produits' => [...]] devient la variable $produits
        ob_start();                                                   // on commence à "enregistrer" ce qui est affiché
        require $fichier;                                             // la vue écrit son HTML (dans la mémoire tampon)
        return ob_get_clean();                                        // on récupère ce HTML et on arrête l'enregistrement
    }

    // Redirige vers une autre page du BackOffice avec un message
    protected function retour($page, $message = null, $type = 'success', $params = [])
    {
        if ($message) {                                               // s'il y a un message...
            flash($message, $type);                                   // ...on le garde pour la page suivante
        }
        rediriger(url($page, $params));                               // et on change de page
    }

    // Les actions qui modifient les données : POST obligatoire + jeton CSRF valide
    protected function exigerPost($pageRetour)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {                  // un simple lien (GET) ne doit rien supprimer
            $this->retour($pageRetour);                               // on renvoie vers la liste
        }
        if (!AuthBoutiqueController::verifyCsrfToken($_POST['csrf_token'] ?? null)) { // le formulaire vient-il de notre site ?
            $this->retour($pageRetour, "Jeton de sécurité invalide. Réessayez.", 'error'); // non : on refuse
        }
    }
}

?>
