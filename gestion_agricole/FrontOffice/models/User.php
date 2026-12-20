<?php
declare(strict_types=1);

/** Objet métier User : aucun SQL dans cette classe. */
class User
{
    private ?int $id;
    private string $name;
    private string $email;
    private string $passwordHash;
    private string $role;

    public function __construct(?int $id=null, string $name='', string $email='', string $passwordHash='', string $role='agriculteur')
    {
        $this->id=$id; $this->setName($name); $this->setEmail($email);
        $this->passwordHash=$passwordHash; $this->setRole($role);
    }
    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id=$id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name=trim($name); }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email=strtolower(trim($email)); }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function setPasswordHash(string $hash): void { $this->passwordHash=$hash; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void
    {
        if (!in_array($role, ['admin','agriculteur'], true)) { throw new InvalidArgumentException('Rôle invalide.'); }
        $this->role=$role;
    }
}
