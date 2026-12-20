<?php
declare(strict_types=1);

class UserController
{
    private PDO $db;
    public function __construct() { requireAdmin(); $this->db=Database::getConnection(); }

    public function index(): void
    {
        $users=$this->db->query('SELECT id,name,email,role,created_at FROM users ORDER BY id DESC')->fetchAll();
        render('users/index',['users'=>$users],'Gestion des utilisateurs');
    }
    public function create(): void { render('users/form',['user'=>null],'Ajouter un utilisateur'); }
    public function store(): void
    {
        $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??'')));
        $password=(string)($_POST['password']??''); $role=(string)($_POST['role']??'agriculteur');
        if (!validText($name, 120) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || !in_array($role,['admin','agriculteur'],true) || strlen($password)<10 || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password)) {
            flash('Données invalides. Le mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule et un chiffre.','error'); redirect(url('users','create'));
        }
        $user=new User(null,$name,$email,password_hash($password,PASSWORD_DEFAULT),$role);
        try {
            $stmt=$this->db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(:name,:email,:hash,:role)');
            $stmt->execute(['name'=>$user->getName(),'email'=>$user->getEmail(),'hash'=>$user->getPasswordHash(),'role'=>$user->getRole()]);
            flash('Utilisateur créé avec succès.');
        } catch (PDOException $e) { flash('Impossible de créer cet utilisateur. Vérifiez que l’e-mail n’est pas déjà utilisé.','error'); }
        redirect(url('users'));
    }
    public function edit(): void
    {
        $id=(int)($_GET['id']??0); $stmt=$this->db->prepare('SELECT id,name,email,role FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]); $row=$stmt->fetch();
        if (!$row) { flash('Utilisateur introuvable.','error'); redirect(url('users')); }
        render('users/form',['user'=>$row],'Modifier un utilisateur');
    }
    public function update(): void
    {
        $id=(int)($_GET['id']??0); $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??'')));
        $role=(string)($_POST['role']??'agriculteur'); $password=(string)($_POST['password']??'');
        if ($id<1 || !validText($name, 120) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || !in_array($role,['admin','agriculteur'],true)) { flash('Informations invalides.','error'); redirect(url('users','edit',['id'=>$id])); }
        $stmt=$this->db->prepare('SELECT role FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]); $old=$stmt->fetch();
        if (!$old) { flash('Utilisateur introuvable.','error'); redirect(url('users')); }
        if ($id===(int)currentUser()['id'] && $role!=='admin') { flash('Vous ne pouvez pas retirer votre propre rôle administrateur.','error'); redirect(url('users','edit',['id'=>$id])); }
        if ($old['role']==='admin' && $role!=='admin') {
            $count=(int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            if ($count<=1) { flash('Impossible de rétrograder le dernier administrateur.','error'); redirect(url('users','edit',['id'=>$id])); }
        }
        $user=new User($id,$name,$email,'',$role);
        try {
            if ($password!=='') {
                if (strlen($password)<10 || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password)) { flash('Le nouveau mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule et un chiffre.','error'); redirect(url('users','edit',['id'=>$id])); }
                $sql='UPDATE users SET name=:name,email=:email,role=:role,password_hash=:hash WHERE id=:id';
                $params=['name'=>$user->getName(),'email'=>$user->getEmail(),'role'=>$user->getRole(),'hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id];
            } else { $sql='UPDATE users SET name=:name,email=:email,role=:role WHERE id=:id'; $params=['name'=>$user->getName(),'email'=>$user->getEmail(),'role'=>$user->getRole(),'id'=>$id]; }
            $stmt=$this->db->prepare($sql); $stmt->execute($params);
            if ($id===(int)currentUser()['id']) { $_SESSION['user']['name']=$name; $_SESSION['user']['email']=$email; }
            flash('Utilisateur modifié avec succès.');
        } catch (PDOException $e) { flash('Modification impossible. Vérifiez que l’e-mail est unique.','error'); }
        redirect(url('users'));
    }
    public function delete(): void
    {
        $id=(int)($_GET['id']??0);
        if ($id===(int)currentUser()['id']) { flash('Vous ne pouvez pas supprimer votre propre compte.','error'); redirect(url('users')); }
        $stmt=$this->db->prepare('SELECT role FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]); $row=$stmt->fetch();
        if (!$row) { flash('Utilisateur introuvable.','error'); redirect(url('users')); }
        if ($row['role']==='admin' && (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()<=1) { flash('Impossible de supprimer le dernier administrateur.','error'); redirect(url('users')); }
        $stmt=$this->db->prepare('SELECT COUNT(*) FROM exploitation WHERE user_id=:id'); $stmt->execute(['id'=>$id]);
        if ((int)$stmt->fetchColumn()>0) { flash('Cet utilisateur possède encore des exploitations. Réattribuez ou supprimez ses données avant de le supprimer.','error'); redirect(url('users')); }
        $stmt=$this->db->prepare('DELETE FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]);
        flash('Utilisateur supprimé.'); redirect(url('users'));
    }
}
