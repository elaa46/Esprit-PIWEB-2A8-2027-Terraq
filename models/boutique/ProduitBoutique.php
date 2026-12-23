<?php
// =========================================================
// Modèle ProduitBoutique : une offre publiée par un vendeur (ferme)
// Règle MVC de l'atelier : attributs privés + getters/setters + fromArray()
// =========================================================

class ProduitBoutique
{
    // ---------- ATTRIBUTS ----------
    private $idProduit;                                               // identifiant
    private $idVendeur;                                               // ferme qui vend ce produit
    private $nom;                                                     // nom
    private $categorie;                                               // catégorie (liste fixe)
    private $description;                                             // description
    private $prix;                                                    // prix en dinars
    private $unite;                                                   // unité de vente
    private $stock;                                                   // quantité disponible
    private $image;                                                   // nom du fichier image
    private $bio;                                                     // 1 = bio
    private $actif;                                                   // 1 = publié sur la boutique

    // ---------- CONSTRUCTEUR ----------
    public function __construct($idVendeur = 0, $nom = '', $categorie = '', $description = '', $prix = 0, $unite = 'kg',
                                $stock = 0, $image = 'marche.jpg', $bio = 0, $idProduit = null, $actif = 1)
    {
        $this->idProduit = $idProduit;                                // identifiant
        $this->idVendeur = $idVendeur;                                // vendeur
        $this->nom = $nom;                                            // nom
        $this->categorie = $categorie;                                // catégorie
        $this->description = $description;                            // description
        $this->prix = $prix;                                          // prix
        $this->unite = $unite;                                        // unité
        $this->stock = $stock;                                        // stock
        $this->image = $image;                                        // image
        $this->bio = $bio;                                            // bio
        $this->actif = $actif;                                        // publié ?
    }

    // ---------- GETTERS ----------
    public function getIdProduit() { return $this->idProduit; }       // identifiant
    public function getIdVendeur() { return $this->idVendeur; }       // vendeur
    public function getNom() { return $this->nom; }                   // nom
    public function getCategorie() { return $this->categorie; }       // catégorie
    public function getDescription() { return $this->description; }   // description
    public function getPrix() { return $this->prix; }                 // prix
    public function getUnite() { return $this->unite; }               // unité
    public function getStock() { return $this->stock; }               // stock
    public function getImage() { return $this->image; }               // image
    public function getBio() { return $this->bio; }                   // bio
    public function getActif() { return $this->actif; }               // publié ?

    // ---------- SETTERS ----------
    public function setIdProduit($id) { $this->idProduit = $id; }     // identifiant
    public function setIdVendeur($id) { $this->idVendeur = $id; }     // vendeur
    public function setNom($nom) { $this->nom = $nom; }               // nom
    public function setCategorie($c) { $this->categorie = $c; }       // catégorie
    public function setDescription($d) { $this->description = $d; }   // description
    public function setPrix($prix) { $this->prix = $prix; }           // prix
    public function setUnite($u) { $this->unite = $u; }               // unité
    public function setStock($stock) { $this->stock = $stock; }       // stock
    public function setImage($image) { $this->image = $image; }       // image
    public function setBio($bio) { $this->bio = $bio; }               // bio
    public function setActif($a) { $this->actif = $a; }               // publié ?

    // ---------- Ligne SQL -> objet Produit ----------
    public static function fromArray(array $l)
    {
        $p = new self();                                              // objet vide
        $p->setIdProduit((int) ($l['idProduit'] ?? 0));               // identifiant
        $p->setIdVendeur((int) ($l['idVendeur'] ?? 0));               // vendeur
        $p->setNom((string) ($l['nom'] ?? ''));                       // nom
        $p->setCategorie((string) ($l['categorie'] ?? ''));           // catégorie
        $p->setDescription((string) ($l['description'] ?? ''));       // description
        $p->setPrix((float) ($l['prix'] ?? 0));                       // prix
        $p->setUnite((string) ($l['unite'] ?? 'kg'));                 // unité
        $p->setStock((int) ($l['stock'] ?? 0));                       // stock
        $p->setImage((string) ($l['image'] ?? 'marche.jpg'));         // image
        $p->setBio((int) ($l['bio'] ?? 0));                           // bio
        $p->setActif((int) ($l['actif'] ?? 1));                       // publié ?
        return $p;                                                    // objet rempli
    }
}

?>
