<?php

// Connexion / déconnexion de l'administration
class SigninUtilisateursController extends ControllerUtilisateurs
{
    protected $page = 'signin';  // attribut page
    protected $title = 'Connexion · TERRAQ Admin';  // attribut title
    protected $public = true;

    public function index()
    {
        if (AuthController::peut('dashboard.voir')) {
            $this->retour('dashboard');  // retour vers une autre page avec un message
        }

        $erreur = '';
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            Securite::exigerCsrf(url('signin'));  // contrôle du jeton CSRF
            $email = trim($_POST['email'] ?? '');  // valeur saisie dans le formulaire, sans espaces autour
            [$ok, $message] = (new AuthController())->connecter($email, $_POST['motDePasse'] ?? '', true);
            if ($ok) {
                $this->retour('dashboard', $message);  // retour vers une autre page avec un message
            }
            $erreur = $message;
        }

        // la page de connexion n'utilise pas le layout (pas de sidebar)
        $title = $this->title;  // titre de l'onglet
        require __DIR__ . '/../../../views/BackOffice/utilisateurs/pages/signin.php';  // on charge le fichier signin.php
    }

    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Securite::verifierCsrf()) {  // contrôle du jeton CSRF
            AuthController::deconnecter();
        }
        $this->retour('signin');  // retour vers une autre page avec un message
    }
}

?>
