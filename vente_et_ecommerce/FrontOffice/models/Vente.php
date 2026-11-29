<?php
// =========================================================
// Modèle Vente : UN produit vendu dans UNE commande
// Clés étrangères : idCommande (-> commande), idProduit (-> produit), idVendeur (-> vendeur)
// Règle MVC de l'atelier : attributs privés + getters/setters + fromArray()
// =========================================================

class Vente
{
    // ---------- ATTRIBUTS ----------
    private $idVente;                                                 // identifiant (clé primaire)
    private $idCommande;                                              // commande à laquelle la vente appartient (jointure)
    private $idProduit;                                               // produit vendu
    private $idVendeur;                                               // ferme qui a vendu
    private $dateVente;                                               // date de la vente
    private $quantite;                                                // quantité vendue
    private $prixUnitaire;                                            // prix au moment de la vente
    private $montant;                                                 // quantité x prix unitaire
    private $statutVente;                                             // En attente, Confirmée, Livrée, Annulée

    // ---------- CONSTRUCTEUR ----------
    public function __construct($idCommande = 0, $idProduit = 0, $idVendeur = 0, $quantite = 1, $prixUnitaire = 0,
                                $statutVente = 'En attente', $idVente = null, $dateVente = null)
    {
        $this->idVente = $idVente;                                    // null pour une nouvelle vente
        $this->idCommande = $idCommande;                              // commande
        $this->idProduit = $idProduit;                                // produit
        $this->idVendeur = $idVendeur;                                // vendeur
        $this->quantite = $quantite;                                  // quantité
        $this->prixUnitaire = $prixUnitaire;                          // prix unitaire
        $this->montant = (float) $quantite * (float) $prixUnitaire;   // le montant se calcule tout seul
        $this->statutVente = $statutVente;                            // statut
        $this->dateVente = $dateVente;                                // date
    }

    // ---------- GETTERS ----------
    public function getIdVente() { return $this->idVente; }           // identifiant
    public function getIdCommande() { return $this->idCommande; }     // commande
    public function getIdProduit() { return $this->idProduit; }       // produit
    public function getIdVendeur() { return $this->idVendeur; }       // vendeur
    public function getDateVente() { return $this->dateVente; }       // date
    public function getQuantite() { return $this->quantite; }         // quantité
    public function getPrixUnitaire() { return $this->prixUnitaire; } // prix unitaire
    public function getMontant() { return $this->montant; }           // montant
    public function getStatutVente() { return $this->statutVente; }   // statut

    // ---------- SETTERS ----------
    public function setIdVente($id) { $this->idVente = $id; }         // identifiant
    public function setIdCommande($id) { $this->idCommande = $id; }   // commande
    public function setIdProduit($id) { $this->idProduit = $id; }     // produit
    public function setIdVendeur($id) { $this->idVendeur = $id; }     // vendeur
    public function setDateVente($d) { $this->dateVente = $d; }       // date
    public function setQuantite($q) { $this->quantite = $q; $this->montant = (float) $q * (float) $this->prixUnitaire; } // quantité (le montant suit)
    public function setPrixUnitaire($p) { $this->prixUnitaire = $p; $this->montant = (float) $this->quantite * (float) $p; } // prix (le montant suit)
    public function setStatutVente($s) { $this->statutVente = $s; }   // statut

    // ---------- Ligne SQL -> objet Vente ----------
    public static function fromArray(array $l)
    {
        $v = new self();                                              // objet vide
        $v->setIdVente((int) ($l['idVente'] ?? 0));                   // identifiant
        $v->setIdCommande((int) ($l['idCommande'] ?? 0));             // commande
        $v->setIdProduit((int) ($l['idProduit'] ?? 0));               // produit
        $v->setIdVendeur((int) ($l['idVendeur'] ?? 0));               // vendeur
        $v->setPrixUnitaire((float) ($l['prixUnitaire'] ?? 0));       // prix unitaire
        $v->setQuantite((int) ($l['quantite'] ?? 1));                 // quantité
        $v->setStatutVente((string) ($l['statutVente'] ?? 'En attente')); // statut
        $v->setDateVente((string) ($l['dateVente'] ?? ''));           // date
        return $v;                                                    // objet rempli
    }
}

?>
