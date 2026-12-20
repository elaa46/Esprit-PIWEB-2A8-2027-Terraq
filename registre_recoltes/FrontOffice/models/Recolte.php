<?php
// =========================================================
// Recolte : une pesée de récolte (culture, parcelle, date, poids)
// POO : attributs privés + getters/setters.
// Clé étrangère : idCategorie → categorie_recolte.id (jointure Catégorie 1 — N Récolte)
// =========================================================
class Recolte
{
    private $id;
    private $idUtilisateur;
    private $idCategorie;
    private $culture;
    private $parcelle;
    private $dateRecolte;
    private $poids;
    private $notes;
    private $nomCategorie = '';   // rempli par la jointure

    public function __construct($id = null, $idUtilisateur = 0, $idCategorie = 0, $culture = '', $parcelle = '',
                                $dateRecolte = '', $poids = 0, $notes = '')
    {
        $this->id = $id;
        $this->idUtilisateur = (int) $idUtilisateur;
        $this->idCategorie = (int) $idCategorie;
        $this->culture = trim($culture);
        $this->parcelle = trim($parcelle);
        $this->dateRecolte = $dateRecolte;
        $this->poids = (float) $poids;
        $this->notes = trim((string) $notes);
    }

    public static function depuisLigne(array $l)
    {
        $r = new Recolte((int) $l['id'], (int) $l['utilisateur_id'], (int) $l['categorie_id'], $l['culture'],
            $l['parcelle'], $l['date_recolte'], $l['poids'], $l['notes']);
        $r->setNomCategorie($l['nom_categorie'] ?? '');
        return $r;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function setIdUtilisateur($id) { $this->idUtilisateur = (int) $id; }

    public function getIdCategorie() { return $this->idCategorie; }
    public function setIdCategorie($id) { $this->idCategorie = (int) $id; }

    public function getCulture() { return $this->culture; }
    public function setCulture($c) { $this->culture = trim($c); }

    public function getParcelle() { return $this->parcelle; }
    public function setParcelle($p) { $this->parcelle = trim($p); }

    public function getDateRecolte() { return $this->dateRecolte; }
    public function setDateRecolte($d) { $this->dateRecolte = $d; }

    public function getPoids() { return $this->poids; }
    public function setPoids($p) { $this->poids = (float) $p; }

    public function getNotes() { return $this->notes; }
    public function setNotes($n) { $this->notes = trim((string) $n); }

    public function getNomCategorie() { return $this->nomCategorie; }
    public function setNomCategorie($n) { $this->nomCategorie = $n; }
}
