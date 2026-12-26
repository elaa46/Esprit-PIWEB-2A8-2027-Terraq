<?php
// =========================================================
// Modèle CompteCatalogue : représente UN compte (table users)
// Copié de l'atelier "Sessions et Sécurité" : attributs privés,
// getters / setters et fromArray(). Aucune requête SQL ici.
// =========================================================

class CompteCatalogue
{
    // ---------- ATTRIBUTS ----------
    private int $id = 0;                                              // identifiant du compte
    private string $username = '';                                    // nom d'utilisateur (unique)
    private string $email = '';                                       // e-mail (unique)
    private string $password = '';                                    // mot de passe HACHÉ (jamais en clair)
    private string $role = 'user';                                    // 'user' (FrontOffice) ou 'admin' (BackOffice)
    private string $createdAt = '';                                   // date de création du compte

    // ---------- CONSTRUCTEUR ----------
    public function __construct()
    {
        // rien à faire : les valeurs par défaut sont déjà données plus haut
    }

    // ---------- GETTERS ----------
    public function getId(): int { return $this->id; }                // renvoie l'identifiant
    public function getUsername(): string { return $this->username; } // renvoie le nom d'utilisateur
    public function getEmail(): string { return $this->email; }       // renvoie l'e-mail
    public function getPassword(): string { return $this->password; } // renvoie le hachage du mot de passe
    public function getRole(): string { return $this->role; }         // renvoie le rôle
    public function getCreatedAt(): string { return $this->createdAt; } // renvoie la date de création

    // ---------- SETTERS ----------
    public function setId(int $id): void { $this->id = $id; }         // change l'identifiant
    public function setUsername(string $u): void { $this->username = $u; } // change le nom d'utilisateur
    public function setEmail(string $e): void { $this->email = $e; }  // change l'e-mail
    public function setPassword(string $p): void { $this->password = $p; } // change le hachage
    public function setRole(string $r): void { $this->role = $r; }    // change le rôle
    public function setCreatedAt(string $d): void { $this->createdAt = $d; } // change la date

    // ---------- Ligne SQL -> objet CompteCatalogue ----------
    public static function fromArray(array $row): self
    {
        $user = new self();                                           // objet vide
        $user->setId((int) ($row['id'] ?? 0));                        // identifiant
        $user->setUsername((string) ($row['username'] ?? ''));        // nom d'utilisateur
        $user->setEmail((string) ($row['email'] ?? ''));              // e-mail
        $user->setPassword((string) ($row['password'] ?? ''));        // hachage du mot de passe
        $user->setRole((string) ($row['role'] ?? 'user'));            // rôle
        $user->setCreatedAt((string) ($row['created_at'] ?? ''));     // date de création
        return $user;                                                 // objet rempli
    }
}

?>
