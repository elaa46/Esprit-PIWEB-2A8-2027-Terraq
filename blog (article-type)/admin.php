<?php
declare(strict_types=1);

// Outil en ligne de commande (CLI uniquement) pour initialiser le premier administrateur.
//   php admin.php adresse@example.com                 -> promeut un compte existant en administrateur
//   php admin.php adresse@example.com conseiller      -> attribue un autre rôle (agriculteur|conseiller|administrateur)
//   php admin.php --create adresse@example.com "Nom Complet" "MotDePasse#2026"   -> crée un administrateur
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/bootstrap.php';

use App\Core\{Authz, Validator};
use App\Models\User;

if (($argv[1] ?? '') === '--create') {
    [$email, $emailError] = Validator::email($argv[2] ?? null);
    [$name, $nameError] = Validator::name($argv[3] ?? null);
    $passwordError = Validator::password($argv[4] ?? null, $email, $name);
    if ($emailError || $nameError || $passwordError) {
        fwrite(STDERR, ($emailError ?? $nameError ?? $passwordError) . "\n");
        exit(1);
    }
    if (User::emailTaken($email)) { fwrite(STDERR, "Ce compte existe déjà.\n"); exit(1); }
    User::createLocal($name, $email, $argv[4], 'administrateur', false);
    echo "Administrateur créé.\n";
    exit(0);
}

$email = strtolower(clean($argv[1] ?? null));
$role = clean($argv[2] ?? 'administrateur');
$rows = $email === '' ? [] : query('SELECT id FROM utilisateurs WHERE lower(email)=?', [$email])->fetchAll();
if (count($rows) !== 1 || !array_key_exists($role, Authz::ROLES)) {
    fwrite(STDERR, "Indiquez une adresse qui correspond à un seul compte déjà inscrit et un rôle valide.\n");
    exit(1);
}
query("UPDATE utilisateurs SET role=?,actif=1,version_session=version_session+1 WHERE id=?", [$role, $rows[0]['id']]);
echo "Rôle « $role » attribué ; compte activé.\n";
