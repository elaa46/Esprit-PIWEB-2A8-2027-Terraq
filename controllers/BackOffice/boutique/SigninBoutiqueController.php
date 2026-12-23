<?php
// =========================================================
// SigninBoutiqueController : connexion / déconnexion de l'administration
// La vérification du mot de passe est faite par AuthBoutiqueController (table users)
// =========================================================

class SigninBoutiqueController extends ControllerBoutique
{
    protected $page = 'signin';                                       // clé de la page
    protected $title = 'Connexion · TERRAQ Admin';                    // titre de l'onglet
    protected $public = true;                                         // page accessible sans être connecté

    public function index()
    {
        if (AuthBoutiqueController::hasRole('admin')) {                       // déjà connecté en admin ?
            $this->retour('dashboard');                               // inutile de se reconnecter
        }

        // Intégration : la connexion se fait dans le module Utilisateurs (compte commun).
        // Après la connexion, on revient au tableau de bord ; le rôle ADMIN est vérifié par ControllerBoutique.
        header('Location: ' . terraqUrlConnexion(BO_URL));
        exit;

        $erreurs = [];                                                // messages d'erreur à afficher
        $email = '';                                                  // e-mail à réafficher dans le champ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                  // le formulaire a été envoyé
            $email = trim($_POST['email'] ?? '');                     // on garde l'e-mail saisi
            $auth = new AuthBoutiqueController();                             // contrôleur d'authentification
            $erreurs = $auth->login($_POST);                          // vérifie CSRF + e-mail + mot de passe haché

            if (empty($erreurs)) {                                    // identifiants corrects
                if ($_SESSION['role'] === 'admin') {                  // le rôle vient de la base
                    $this->retour('dashboard', "Bienvenue dans l'administration, " . $_SESSION['username'] . ".");  // retour vers une autre page avec un message
                }
                $auth->logout();                                      // compte "user" : pas le droit d'entrer ici
                terraqDemarrerSession();                                    // nouvelle session vide pour le message
                $erreurs[] = "Ce compte n'a pas accès à l'administration.";
            }
        }

        $title = $this->title;                                        // la page de connexion n'utilise pas le layout (pas de sidebar)
        require __DIR__ . '/../../../views/BackOffice/boutique/pages/signin.php';               // on affiche le formulaire
    }

    public function logout()
    {
        (new AuthBoutiqueController())->logout();                             // on détruit la session
        terraqDemarrerSession();                                            // on rouvre une session vide pour le message
        $this->retour('signin', "Vous êtes déconnecté.");             // retour à la connexion
    }
}

?>
