<?php
/**
 * PratiqueEntite : UNE action durable d'une exploitation (POO : attributs privés + getters/setters).
 * Clé étrangère : idExploitation → exploitation.id (jointure Exploitation 1 — N Pratique).
 */
class PratiqueEntite
{
    private ?int $id = null;
    private string $titre = '';
    private string $categorie = '';
    private string $statut = 'Planifiée';
    private ?string $dateApplication = null;
    private ?string $description = null;
    private int $idExploitation = 0;

    public static function fromArray(array $d): self
    {
        $p = new self();
        $p->setId(isset($d['id']) ? (int) $d['id'] : null);
        $p->setTitre($d['titre'] ?? '');
        $p->setCategorie($d['categorie'] ?? '');
        $p->setStatut($d['statut'] ?? 'Planifiée');
        $p->setDateApplication($d['date_application'] ?? null);
        $p->setDescription($d['description'] ?? null);
        $p->setIdExploitation((int) ($d['exploitation_id'] ?? 0));
        return $p;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = trim($titre); }

    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getDateApplication(): ?string { return $this->dateApplication; }
    public function setDateApplication(?string $date): void { $this->dateApplication = ($date === null || $date === '') ? null : $date; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = ($description === null || trim($description) === '') ? null : trim($description); }

    public function getIdExploitation(): int { return $this->idExploitation; }
    public function setIdExploitation(int $id): void { $this->idExploitation = $id; }
}
