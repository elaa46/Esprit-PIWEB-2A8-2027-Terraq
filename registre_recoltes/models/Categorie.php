<?php
// =========================================================
// Categorie : une catégorie de récolte (ex. « Céréales »)
// POO : attributs privés + getters/setters. Une catégorie appartient à UN agriculteur.
// =========================================================
class Categorie
{
    private $id;
    private $idUtilisateur;   // compte du module Utilisateurs (propriétaire du registre)
    private $nom;
    private $nbRecoltes = 0;  // calculé par la jointure (COUNT)

    public function __construct($id = null, $idUtilisateur = 0, $nom = '')
    {
        $this->id = $id;
        $this->idUtilisateur = (int) $idUtilisateur;
        $this->nom = trim($nom);
    }

    public static function depuisLigne(array $l)
    {
        $c = new Categorie((int) $l['id'], (int) $l['utilisateur_id'], $l['nom']);
        $c->setNbRecoltes((int) ($l['nb_recoltes'] ?? 0));
        return $c;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function setIdUtilisateur($id) { $this->idUtilisateur = (int) $id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = trim($nom); }

    public function getNbRecoltes() { return $this->nbRecoltes; }
    public function setNbRecoltes($n) { $this->nbRecoltes = (int) $n; }
}
