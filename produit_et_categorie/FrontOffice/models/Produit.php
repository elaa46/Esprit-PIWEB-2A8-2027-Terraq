<?php
// =========================================================
// Modèle Produit : représente UN produit agricole
// Il appartient à UNE catégorie (clé étrangère idCategorie -> jointure)
// Règle MVC de l'atelier : attributs privés + getters/setters + fromArray()
// =========================================================

class Produit
{
    // ---------- ATTRIBUTS ----------
    private $idProduit;                                               // identifiant (clé primaire)
    private $idCategorie;                                             // catégorie du produit (clé étrangère)
    private $nom;                                                     // nom du produit
    private $description;                                             // texte de présentation
    private $prix;                                                    // prix en dinars
    private $unite;                                                   // unité de vente (kg, litre, pièce...)
    private $stock;                                                   // quantité disponible
    private $image;                                                   // nom du fichier image
    private $origine;                                                 // région d'origine (Nabeul, Sfax...)
    private $moisDebut;                                               // début de saison (1 = janvier)
    private $moisFin;                                                 // fin de saison (12 = décembre)
    private $bio;                                                     // 1 = produit bio, 0 = non
    private $visible;                                                 // 1 = affiché sur le site, 0 = masqué

    // ---------- CONSTRUCTEUR ----------
    public function __construct($idCategorie = 0, $nom = '', $description = '', $prix = 0, $unite = 'kg', $stock = 0,
                                $image = 'marche.jpg', $origine = '', $moisDebut = 1, $moisFin = 12, $bio = 0,
                                $visible = 1, $idProduit = null)
    {
        $this->idProduit = $idProduit;                                // null tant que le produit n'est pas en base
        $this->idCategorie = $idCategorie;                            // catégorie choisie
        $this->nom = $nom;                                            // nom saisi
        $this->description = $description;                            // description saisie
        $this->prix = $prix;                                          // prix saisi
        $this->unite = $unite;                                        // unité choisie
        $this->stock = $stock;                                        // stock saisi
        $this->image = $image;                                        // image choisie
        $this->origine = $origine;                                    // région saisie
        $this->moisDebut = $moisDebut;                                // mois de début de saison
        $this->moisFin = $moisFin;                                    // mois de fin de saison
        $this->bio = $bio;                                            // case "bio"
        $this->visible = $visible;                                    // case "visible"
    }

    // ---------- GETTERS ----------
    public function getIdProduit() { return $this->idProduit; }       // identifiant
    public function getIdCategorie() { return $this->idCategorie; }   // catégorie
    public function getNom() { return $this->nom; }                   // nom
    public function getDescription() { return $this->description; }   // description
    public function getPrix() { return $this->prix; }                 // prix
    public function getUnite() { return $this->unite; }               // unité
    public function getStock() { return $this->stock; }               // stock
    public function getImage() { return $this->image; }               // image
    public function getOrigine() { return $this->origine; }           // origine
    public function getMoisDebut() { return $this->moisDebut; }       // début de saison
    public function getMoisFin() { return $this->moisFin; }           // fin de saison
    public function getBio() { return $this->bio; }                   // bio ?
    public function getVisible() { return $this->visible; }           // visible ?

    // ---------- SETTERS ----------
    public function setIdProduit($id) { $this->idProduit = $id; }     // change l'identifiant
    public function setIdCategorie($id) { $this->idCategorie = $id; } // change la catégorie
    public function setNom($nom) { $this->nom = $nom; }               // change le nom
    public function setDescription($d) { $this->description = $d; }   // change la description
    public function setPrix($prix) { $this->prix = $prix; }           // change le prix
    public function setUnite($unite) { $this->unite = $unite; }       // change l'unité
    public function setStock($stock) { $this->stock = $stock; }       // change le stock
    public function setImage($image) { $this->image = $image; }       // change l'image
    public function setOrigine($origine) { $this->origine = $origine; } // change l'origine
    public function setMoisDebut($m) { $this->moisDebut = $m; }       // change le début de saison
    public function setMoisFin($m) { $this->moisFin = $m; }           // change la fin de saison
    public function setBio($bio) { $this->bio = $bio; }               // change "bio"
    public function setVisible($v) { $this->visible = $v; }           // change "visible"

    // ---------- Ligne SQL -> objet Produit ----------
    public static function fromArray(array $l)
    {
        $p = new self();                                              // objet vide
        $p->setIdProduit((int) ($l['idProduit'] ?? 0));               // identifiant
        $p->setIdCategorie((int) ($l['idCategorie'] ?? 0));           // catégorie
        $p->setNom((string) ($l['nom'] ?? ''));                       // nom
        $p->setDescription((string) ($l['description'] ?? ''));       // description
        $p->setPrix((float) ($l['prix'] ?? 0));                       // prix (nombre à virgule)
        $p->setUnite((string) ($l['unite'] ?? 'kg'));                 // unité
        $p->setStock((int) ($l['stock'] ?? 0));                       // stock (entier)
        $p->setImage((string) ($l['image'] ?? 'marche.jpg'));         // image
        $p->setOrigine((string) ($l['origine'] ?? ''));               // origine
        $p->setMoisDebut((int) ($l['moisDebut'] ?? 1));               // début de saison
        $p->setMoisFin((int) ($l['moisFin'] ?? 12));                  // fin de saison
        $p->setBio((int) ($l['bio'] ?? 0));                           // bio
        $p->setVisible((int) ($l['visible'] ?? 1));                   // visible
        return $p;                                                    // objet rempli
    }
}

?>
