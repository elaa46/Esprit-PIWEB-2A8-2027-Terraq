<?php

// Connexion / déconnexion de l'administrateur
class SigninController extends Controller
{
    protected $page = 'signin';
    protected $title = 'Connexion · TERRAQ Admin';
    protected $public = true;

    public function index()
    {
        if (!empty($_SESSION['admin'])) {
            $this->retour('dashboard');
        }

        $erreur = '';
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $motDePasse = $_POST['motDePasse'] ?? '';
            if (strcasecmp($email, ADMIN_EMAIL) === 0 && hash_equals(ADMIN_PASSWORD, $motDePasse)) {
                session_regenerate_id(true);
                $_SESSION['admin'] = true;
                $this->retour('dashboard', "Bienvenue dans l'administration TERRAQ.");
            }
            $erreur = "E-mail ou mot de passe incorrect.";
        }

        // La page de connexion n'utilise pas le layout (pas de sidebar)
        $title = $this->title;
        require __DIR__ . '/../views/pages/signin.php';
    }

    public function logout()
    {
        unset($_SESSION['admin']);
        $this->retour('signin', "Vous êtes déconnecté.");
    }
}

?>
