<?php

// Produit : un produit agricole qui appartient à une catégorie
class Produit
{
    private $idProduit;
    private $idCategorie;
    private $nom;
    private $description;
    private $prix;
    private $unite;
    private $stock;
    private $image;
    private $origine;
    private $moisDebut;
    private $moisFin;
    private $bio;
    private $visible;

    public function __construct($idCategorie, $nom, $description, $prix, $unite, $stock, $image, $origine,
                                $moisDebut, $moisFin, $bio = 0, $visible = 1, $idProduit = null)
    {
        $this->idProduit = $idProduit;
        $this->idCategorie = $idCategorie;
        $this->nom = $nom;
        $this->description = $description;
        $this->prix = $prix;
        $this->unite = $unite;
        $this->stock = $stock;
        $this->image = $image;
        $this->origine = $origine;
        $this->moisDebut = $moisDebut;
        $this->moisFin = $moisFin;
        $this->bio = $bio;
        $this->visible = $visible;
    }

    public function getIdProduit() { return $this->idProduit; }
    public function getIdCategorie() { return $this->idCategorie; }
    public function getNom() { return $this->nom; }
    public function getDescription() { return $this->description; }
    public function getPrix() { return $this->prix; }
    public function getUnite() { return $this->unite; }
    public function getStock() { return $this->stock; }
    public function getImage() { return $this->image; }
    public function getOrigine() { return $this->origine; }
    public function getMoisDebut() { return $this->moisDebut; }
    public function getMoisFin() { return $this->moisFin; }
    public function getBio() { return $this->bio; }
    public function getVisible() { return $this->visible; }

    public function setPrix($prix) { $this->prix = $prix; }
    public function setStock($stock) { $this->stock = $stock; }
    public function setImage($image) { $this->image = $image; }

    // Unités de vente proposées dans le formulaire
    public static function unites()
    {
        return ['kg', 'litre', 'pièce', 'botte', 'barquette', 'pot', 'plateau', 'sachet'];
    }

    // Le produit est-il de saison pendant ce mois ? (gère les saisons à cheval sur 2 années, ex : novembre → février)
    public static function estDeSaison($moisDebut, $moisFin, $mois)
    {
        if ($moisDebut <= $moisFin) {
            return $mois >= $moisDebut && $mois <= $moisFin;
        }
        return $mois >= $moisDebut || $mois <= $moisFin;
    }

    // Contrôle de saisie : retourne un tableau d'erreurs (vide si tout est correct)
    public function valider()
    {
        $erreurs = [];
        if (mb_strlen(trim($this->nom)) < 3 || mb_strlen(trim($this->nom)) > 100) {
            $erreurs['nom'] = "Le nom doit contenir entre 3 et 100 caractères.";
        }
        if (empty($this->idCategorie)) {
            $erreurs['idCategorie'] = "Choisissez une catégorie.";
        }
        if (mb_strlen(trim($this->description)) < 10) {
            $erreurs['description'] = "La description doit contenir au moins 10 caractères.";
        }
        if (!is_numeric($this->prix) || $this->prix <= 0) {
            $erreurs['prix'] = "Le prix doit être un nombre supérieur à 0.";
        }
        if (!ctype_digit((string) $this->stock)) {
            $erreurs['stock'] = "Le stock doit être un nombre entier positif.";
        }
        if (!in_array($this->unite, self::unites())) {
            $erreurs['unite'] = "Unité invalide.";
        }
        if (mb_strlen(trim($this->origine)) < 2) {
            $erreurs['origine'] = "Indiquez la région d'origine.";
        }
        if ($this->moisDebut < 1 || $this->moisDebut > 12 || $this->moisFin < 1 || $this->moisFin > 12) {
            $erreurs['saison'] = "Choisissez les mois de début et de fin de saison.";
        }
        return $erreurs;
    }
}

?>
