<?php
declare(strict_types=1);
namespace App\Models;

/** TypeArticle : UNE catégorie d'articles (POO : attributs privés + getters/setters). */
final class TypeArticle
{
    private ?int $id = null;
    private string $nom = '';
    private string $description = '';

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = trim($nom); }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = trim($description); }
}
