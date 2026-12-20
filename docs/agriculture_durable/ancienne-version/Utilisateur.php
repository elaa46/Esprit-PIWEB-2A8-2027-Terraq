<?php
/** Modèle Utilisateur (connexion) */
class Utilisateur
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->ensureTable();
    }

    /** Crée la table « utilisateur » et les comptes de test si elle n'existe pas encore */
    private function ensureTable(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS utilisateur (
            id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nom           VARCHAR(100) NOT NULL,
            email         VARCHAR(150) NOT NULL UNIQUE,
            mot_de_passe  VARCHAR(255) NOT NULL,
            role          ENUM('admin','user') NOT NULL DEFAULT 'user',
            created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        if ((int)$this->db->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn() === 0) {
            $st = $this->db->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (:n, :e, :p, :r)');
            foreach ([
                ['Administrateur', 'admin@terraq.tn', 'Admin@123', 'admin'],
                ['Agriculteur',    'user@terraq.tn',  'User@1234', 'user'],
            ] as [$nom, $email, $pwd, $role]) {
                $st->execute([':n' => $nom, ':e' => $email, ':p' => password_hash($pwd, PASSWORD_BCRYPT), ':r' => $role]);
            }
        }
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->db->prepare('SELECT * FROM utilisateur WHERE email = :email');
        $st->execute([':email' => $email]);
        return $st->fetch() ?: null;
    }

    /** Contrôle de saisie (PHP) : email valide + mot de passe renseigné */
    public function validateLogin(string $email, string $password): array
    {
        $e = [];
        if ($email === '') $e['email'] = "L'email est obligatoire.";
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $e['email'] = "Format d'email invalide.";
        elseif (str_len($email) > 150) $e['email'] = '150 caractères maximum.';

        if ($password === '') $e['mot_de_passe'] = 'Le mot de passe est obligatoire.';
        elseif (str_len($password) < 6) $e['mot_de_passe'] = 'Le mot de passe doit contenir au moins 6 caractères.';
        return $e;
    }
}
