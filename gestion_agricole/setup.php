<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
$db=Database::getConnection();
$count=(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count>0) { redirect(url('auth','login')); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??'');
    if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10 || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password)) $error='Nom, e-mail ou mot de passe invalide. Mot de passe : 10 caractères minimum avec majuscule, minuscule et chiffre.';
    else {
        $stmt=$db->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(:name,:email,:hash,'admin')");
        try { $stmt->execute(['name'=>$name,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]); flash('Compte administrateur créé. Connectez-vous.'); redirect(url('auth','login')); }
        catch (PDOException $e) { $error='Impossible de créer le compte. Vérifiez la base de données.'; }
    }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Configuration initiale</title><link rel="stylesheet" href="FrontOffice/views/assets/css/app.css"></head><body class="setup-page"><main class="auth-card"><h1>Créer le premier administrateur</h1><p>Cette page est disponible uniquement tant qu'aucun utilisateur n'existe.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrfField()?><label>Nom complet<input name="name" required maxlength="120"></label><label>E-mail<input type="email" name="email" required></label><label>Mot de passe<input type="password" name="password" minlength="10" required></label><button class="btn btn-primary" type="submit">Créer l'administrateur</button></form></main></body></html>
