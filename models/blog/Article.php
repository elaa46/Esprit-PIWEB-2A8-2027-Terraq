<?php
declare(strict_types=1);
namespace App\Models;

/**
 * Article : UN article du blog (POO : attributs privés + getters/setters).
 * Clé étrangère : typeId → types_articles.id (jointure Type 1 — N Article).
 * Le modèle Blog (requêtes PDO) remplit cet objet puis lit ses valeurs avec les getters.
 */
final class Article
{
    private ?int $id = null;
    private int $auteurId = 0;
    private int $typeId = 0;
    private string $titre = '';
    private string $contenu = '';
    private ?string $imageUrl = null;
    private ?string $videoUrl = null;
    private bool $publie = false;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getAuteurId(): int { return $this->auteurId; }
    public function setAuteurId(int $id): void { $this->auteurId = $id; }

    public function getTypeId(): int { return $this->typeId; }
    public function setTypeId(int $id): void { $this->typeId = $id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = trim($titre); }

    public function getContenu(): string { return $this->contenu; }
    public function setContenu(string $contenu): void { $this->contenu = trim($contenu); }

    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function setImageUrl(?string $url): void { $this->imageUrl = $url ?: null; }

    public function getVideoUrl(): ?string { return $this->videoUrl; }
    public function setVideoUrl(?string $url): void { $this->videoUrl = $url ?: null; }

    public function isPublie(): bool { return $this->publie; }
    public function setPublie(bool $publie): void { $this->publie = $publie; }
}
