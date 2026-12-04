<?php
/** Connexion / déconnexion */
class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) $this->redirect(entry($this->area));

        $email = ''; $errors = [];
        if ($this->isPost()) {
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['mot_de_passe'] ?? '';
            $model    = new Utilisateur();
            $errors   = $model->validateLogin($email, $password);

            if (!$errors) {
                $u = $model->findByEmail($email);
                if ($u && password_verify($password, $u['mot_de_passe'])) {
                    Auth::login($u);
                    $this->redirect(entry($this->area));
                }
                $errors['global'] = 'Email ou mot de passe incorrect.';
            }
        }
        $this->render('auth/login', ['pageTitle' => 'Connexion', 'email' => $email, 'errors' => $errors], false);
    }

    public function logout(): void
    {
        $this->requirePost(entry($this->area));
        Auth::logout();
        $this->flash('success', 'Vous êtes déconnecté.');
        $this->redirect(url($this->area, 'auth', 'login'));
    }
}
