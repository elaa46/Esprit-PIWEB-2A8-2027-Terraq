<?php

// Catégorie : une famille de produits (Fruits, Légumes...)
class Categorie
{
    private $idCategorie;
    private $nom;
    private $description;
    private $image;
    private $couleur;

    public function __construct($nom, $description, $image = 'marche.jpg', $couleur = '#15803D', $idCategorie = null)
    {
        $this->idCategorie = $idCategorie;
        $this->nom = $nom;
        $this->description = $description;
        $this->image = $image;
        $this->couleur = $couleur;
    }

    public function getIdCategorie() { return $this->idCategorie; }
    public function getNom() { return $this->nom; }
    public function getDescription() { return $this->description; }
    public function getImage() { return $this->image; }
    public function getCouleur() { return $this->couleur; }

    public function setNom($nom) { $this->nom = $nom; }
    public function setDescription($description) { $this->description = $description; }
    public function setImage($image) { $this->image = $image; }
    public function setCouleur($couleur) { $this->couleur = $couleur; }

    // Contrôle de saisie : retourne un tableau d'erreurs (vide si tout est correct)
    public function valider()
    {
        $erreurs = [];
        if (mb_strlen(trim($this->nom)) < 3 || mb_strlen(trim($this->nom)) > 60) {
            $erreurs['nom'] = "Le nom doit contenir entre 3 et 60 caractères.";
        }
        if (mb_strlen(trim($this->description)) < 10) {
            $erreurs['description'] = "La description doit contenir au moins 10 caractères.";
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $this->couleur)) {
            $erreurs['couleur'] = "Couleur invalide.";
        }
        return $erreurs;
    }
}

?>
