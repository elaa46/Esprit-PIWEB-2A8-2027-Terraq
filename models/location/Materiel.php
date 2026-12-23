<?php
// =========================================================
// Materiel : un équipement agricole proposé à la location
// POO : attributs privés + getters/setters
// =========================================================
class Materiel
{
    const CATEGORIES = ['Tracteur', 'Drone', 'Irrigation', 'Récolte', 'Outil'];

    private $idMateriel;
    private $nom;
    private $categorie;
    private $description;
    private $prixJour;
    private $quantiteTotale;
    private $disponible;
    private $quantiteLouee = 0;   // exemplaires loués aujourd'hui (calculé par jointure)
    private $nbLocations = 0;     // nombre de locations (calculé par jointure)

    public function __construct($idMateriel = null, $nom = '', $categorie = '', $description = '', $prixJour = 0, $quantiteTotale = 1, $disponible = 1)
    {
        $this->idMateriel = $idMateriel;
        $this->nom = trim($nom);
        $this->categorie = $categorie;
        $this->description = trim((string) $description);
        $this->prixJour = (float) $prixJour;
        $this->quantiteTotale = (int) $quantiteTotale;
        $this->disponible = (int) $disponible;
    }

    public static function depuisLigne(array $l)
    {
        $m = new Materiel((int) $l['idMateriel'], $l['nom'], $l['categorie'], $l['description'], $l['prixJour'], $l['quantiteTotale'], $l['disponible']);
        $m->setQuantiteLouee((int) ($l['quantiteLouee'] ?? 0));
        $m->setNbLocations((int) ($l['nbLocations'] ?? 0));
        return $m;
    }

    public function getIdMateriel() { return $this->idMateriel; }
    public function setIdMateriel($id) { $this->idMateriel = $id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = trim($nom); }

    public function getCategorie() { return $this->categorie; }
    public function setCategorie($c) { $this->categorie = $c; }

    public function getDescription() { return $this->description; }
    public function setDescription($d) { $this->description = trim((string) $d); }

    public function getPrixJour() { return $this->prixJour; }
    public function setPrixJour($p) { $this->prixJour = (float) $p; }

    public function getQuantiteTotale() { return $this->quantiteTotale; }
    public function setQuantiteTotale($q) { $this->quantiteTotale = (int) $q; }

    public function isDisponible() { return $this->disponible === 1; }
    public function setDisponible($d) { $this->disponible = $d ? 1 : 0; }

    public function getQuantiteLouee() { return $this->quantiteLouee; }
    public function setQuantiteLouee($q) { $this->quantiteLouee = (int) $q; }

    public function getNbLocations() { return $this->nbLocations; }
    public function setNbLocations($n) { $this->nbLocations = (int) $n; }

    /** Exemplaires libres aujourd'hui */
    public function getQuantiteLibre() { return max(0, $this->quantiteTotale - $this->quantiteLouee); }

    /** Petit pictogramme selon la catégorie (affichage) */
    public function getIcone()
    {
        return ['Tracteur' => '🚜', 'Drone' => '🛸', 'Irrigation' => '💧', 'Récolte' => '🌾', 'Outil' => '🛠️'][$this->categorie] ?? '📦';
    }
}
