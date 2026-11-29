<?php
// =========================================================
// Modèle Categorie : représente UNE catégorie (Fruits, Légumes...)
// Règle de l'atelier MVC : le modèle ne contient QUE des attributs privés,
// des getters / setters et fromArray(). Aucune requête SQL ici.
// =========================================================

class Categorie
{
    // ---------- ATTRIBUTS (privés : on y accède par les getters/setters) ----------
    private $idCategorie;                                             // identifiant (clé primaire)
    private $nom;                                                     // nom affiché (unique)
    private $description;                                             // petite phrase de présentation
    private $image;                                                   // nom du fichier image (dans assets/img)
    private $couleur;                                                 // couleur d'accent au format #RRGGBB
    private $dateCreation;                                            // date d'ajout dans la base

    // ---------- CONSTRUCTEUR ----------
    public function __construct($nom = '', $description = '', $image = 'marche.jpg', $couleur = '#2F5D45', $idCategorie = null)
    {
        $this->idCategorie = $idCategorie;                            // null quand la catégorie n'est pas encore en base
        $this->nom = $nom;                                            // on range chaque valeur dans son attribut
        $this->description = $description;                            // description saisie
        $this->image = $image;                                        // image choisie (une image par défaut sinon)
        $this->couleur = $couleur;                                    // couleur choisie (vert par défaut)
        $this->dateCreation = '';                                     // remplie seulement quand on lit depuis la base
    }

    // ---------- GETTERS (lire un attribut) ----------
    public function getIdCategorie() { return $this->idCategorie; }   // renvoie l'identifiant
    public function getNom() { return $this->nom; }                   // renvoie le nom
    public function getDescription() { return $this->description; }   // renvoie la description
    public function getImage() { return $this->image; }               // renvoie le nom de l'image
    public function getCouleur() { return $this->couleur; }           // renvoie la couleur
    public function getDateCreation() { return $this->dateCreation; } // renvoie la date de création

    // ---------- SETTERS (modifier un attribut) ----------
    public function setIdCategorie($id) { $this->idCategorie = $id; } // change l'identifiant
    public function setNom($nom) { $this->nom = $nom; }               // change le nom
    public function setDescription($description) { $this->description = $description; } // change la description
    public function setImage($image) { $this->image = $image; }       // change l'image
    public function setCouleur($couleur) { $this->couleur = $couleur; } // change la couleur
    public function setDateCreation($date) { $this->dateCreation = $date; } // change la date

    // ---------- Transformer une ligne SQL (tableau) en objet Categorie ----------
    public static function fromArray(array $ligne)
    {
        $c = new self();                                              // nouvel objet vide
        $c->setIdCategorie((int) ($ligne['idCategorie'] ?? 0));       // ?? : valeur par défaut si la colonne manque
        $c->setNom((string) ($ligne['nom'] ?? ''));                   // nom
        $c->setDescription((string) ($ligne['description'] ?? ''));   // description
        $c->setImage((string) ($ligne['image'] ?? 'marche.jpg'));     // image
        $c->setCouleur((string) ($ligne['couleur'] ?? '#2F5D45'));    // couleur
        $c->setDateCreation((string) ($ligne['dateCreation'] ?? '')); // date
        return $c;                                                    // l'objet rempli
    }
}

?>
