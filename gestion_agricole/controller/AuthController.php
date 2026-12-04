<?php
declare(strict_types=1);

class AuthController
{
    private PDO $db;
    public function __construct() { $this->db=Database::getConnection(); }

    public function login(): void
    {
        // Intégration : connexion commune dans le module Utilisateurs
        redirect(terraqUrlConnexion(terraqUrl('gestion_agricole/index.php')));
        if (currentUser()) { redirect(url('dashboard')); }
        renderFarmerView('auth/login', [], 'Connexion');
    }

    public function authenticate(): void
    {
        $now=time();
        $lock=$_SESSION['login_lock_until'] ?? 0;
        if ($lock > $now) {
            flash('Trop de tentatives. Réessayez dans quelques minutes.', 'error');
            redirect(url('auth','login'));
        }
        $email=strtolower(trim((string)($_POST['email'] ?? '')));
        $password=(string)($_POST['password'] ?? '');
        $stmt=$this->db->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=:email LIMIT 1');
        $stmt->execute(['email'=>$email]);
        $row=$stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) {
            $_SESSION['login_attempts']=($_SESSION['login_attempts'] ?? 0)+1;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_lock_until']=$now+300;
                $_SESSION['login_attempts']=0;
            }
            flash('Adresse e-mail ou mot de passe incorrect.', 'error');
            redirect(url('auth','login'));
        }
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            $rehash=$this->db->prepare('UPDATE users SET password_hash=:hash WHERE id=:id');
            $rehash->execute(['hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$row['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user']=['id'=>(int)$row['id'],'name'=>$row['name'],'email'=>$row['email'],'role'=>$row['role']];
        $_SESSION['last_activity']=time();
        unset($_SESSION['csrf_token']);
        flash('Bienvenue ' . $row['name'] . ' !');
        redirect(url('dashboard'));
    }

    public function register(): void
    {
        // Intégration : inscription commune (choisir le rôle Agriculteur)
        redirect(terraqUrlInscription());
        if (currentUser()) { redirect(url('dashboard')); }
        renderFarmerView('auth/register', [], 'Créer un compte agriculteur');
    }

    public function storeRegistration(): void
    {
        $name=trim((string)($_POST['name'] ?? ''));
        $email=strtolower(trim((string)($_POST['email'] ?? '')));
        $password=(string)($_POST['password'] ?? '');
        $confirm=(string)($_POST['password_confirm'] ?? '');
        if (!validText($name, 120) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            flash('Veuillez saisir un nom et une adresse e-mail valides.', 'error'); redirect(url('auth','register'));
        }
        if (strlen($password)<10 || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password)) {
            flash('Le mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule et un chiffre.', 'error'); redirect(url('auth','register'));
        }
        if ($password!==$confirm) { flash('Les mots de passe ne correspondent pas.', 'error'); redirect(url('auth','register')); }
        $check=$this->db->prepare('SELECT id FROM users WHERE email=:email');
        $check->execute(['email'=>$email]);
        if ($check->fetch()) { flash('Cette adresse e-mail est déjà utilisée.', 'error'); redirect(url('auth','register')); }
        $user=new User(null,$name,$email,password_hash($password,PASSWORD_DEFAULT),'agriculteur');
        $stmt=$this->db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(:name,:email,:password_hash,:role)');
        $stmt->execute(['name'=>$user->getName(),'email'=>$user->getEmail(),'password_hash'=>$user->getPasswordHash(),'role'=>$user->getRole()]);
        flash('Compte agriculteur créé. Vous pouvez maintenant vous connecter.');
        redirect(url('auth','login'));
    }

    public function logout(): void
    {
        $_SESSION=[];
        if (ini_get('session.use_cookies')) {
            $params=session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect(url('auth','login'));
    }
}
