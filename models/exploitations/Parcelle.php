<?php
declare(strict_types=1);

/** Objet métier Parcelle : attributs privés, getters et setters. */
class Parcelle
{
    private ?int $id;
    private int $exploitationId;
    private string $nom;
    private string $culture;
    private float $surface;
    private float $perimetre;
    private string $typeSol;

    public function __construct(?int $id=null, int $exploitationId=0, string $nom='', string $culture='', float $surface=0, float $perimetre=0, string $typeSol='')
    {
        $this->id=$id; $this->exploitationId=$exploitationId; $this->setNom($nom); $this->setCulture($culture);
        $this->setSurface($surface); $this->setPerimetre($perimetre); $this->setTypeSol($typeSol);
    }
    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id=$id; }
    public function getExploitationId(): int { return $this->exploitationId; }
    public function setExploitationId(int $id): void { $this->exploitationId=$id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $value): void { $this->nom=trim($value); }
    public function getCulture(): string { return $this->culture; }
    public function setCulture(string $value): void { $this->culture=trim($value); }
    public function getSurface(): float { return $this->surface; }
    public function setSurface(float $value): void { $this->surface=$value; }
    public function getPerimetre(): float { return $this->perimetre; }
    public function setPerimetre(float $value): void { $this->perimetre=$value; }
    public function getTypeSol(): string { return $this->typeSol; }
    public function setTypeSol(string $value): void { $this->typeSol=trim($value); }
}
