<?php
// =========================================================
// Modèle ECommerce : représente UNE commande passée en ligne
// Une commande contient plusieurs ventes (jointure vente.idCommande -> commande.idCommande)
// Règle MVC de l'atelier : attributs privés + getters/setters + fromArray()
// =========================================================

class ECommerce
{
    // ---------- ATTRIBUTS ----------
    private $idCommande;                                              // identifiant (clé primaire)
    private $reference;                                               // référence lisible (ex : TQ-1004)
    private $nomClient;                                               // nom complet du client
    private $emailClient;                                             // e-mail du client
    private $telephoneClient;                                         // téléphone du client
    private $adresseLivraison;                                        // adresse de livraison
    private $ville;                                                   // ville de livraison
    private $modePaiement;                                            // paiement choisi
    private $sousTotal;                                               // total des produits
    private $fraisLivraison;                                          // frais de livraison
    private $total;                                                   // sous-total + frais
    private $dateCommande;                                            // date de la commande
    private $statutCommande;                                          // En attente, Confirmée, Expédiée, Livrée, Annulée

    // ---------- CONSTRUCTEUR ----------
    public function __construct($nomClient = '', $emailClient = '', $telephoneClient = '', $adresseLivraison = '', $ville = '',
                                $modePaiement = '', $sousTotal = 0, $fraisLivraison = 0, $statutCommande = 'En attente',
                                $idCommande = null, $reference = null, $dateCommande = null)
    {
        $this->idCommande = $idCommande;                              // null pour une nouvelle commande
        $this->reference = $reference;                                // calculée après l'insertion
        $this->nomClient = $nomClient;                                // nom
        $this->emailClient = $emailClient;                            // e-mail
        $this->telephoneClient = $telephoneClient;                    // téléphone
        $this->adresseLivraison = $adresseLivraison;                  // adresse
        $this->ville = $ville;                                        // ville
        $this->modePaiement = $modePaiement;                          // paiement
        $this->sousTotal = $sousTotal;                                // sous-total
        $this->fraisLivraison = $fraisLivraison;                      // frais
        $this->total = $sousTotal + $fraisLivraison;                  // le total se déduit des deux montants
        $this->statutCommande = $statutCommande;                      // statut
        $this->dateCommande = $dateCommande;                          // date
    }

    // ---------- GETTERS ----------
    public function getIdCommande() { return $this->idCommande; }     // identifiant
    public function getReference() { return $this->reference; }       // référence
    public function getNomClient() { return $this->nomClient; }       // nom
    public function getEmailClient() { return $this->emailClient; }   // e-mail
    public function getTelephoneClient() { return $this->telephoneClient; } // téléphone
    public function getAdresseLivraison() { return $this->adresseLivraison; } // adresse
    public function getVille() { return $this->ville; }               // ville
    public function getModePaiement() { return $this->modePaiement; } // paiement
    public function getSousTotal() { return $this->sousTotal; }       // sous-total
    public function getFraisLivraison() { return $this->fraisLivraison; } // frais
    public function getTotal() { return $this->total; }               // total
    public function getDateCommande() { return $this->dateCommande; } // date
    public function getStatutCommande() { return $this->statutCommande; } // statut

    // ---------- SETTERS ----------
    public function setIdCommande($id) { $this->idCommande = $id; }   // identifiant
    public function setReference($r) { $this->reference = $r; }       // référence
    public function setNomClient($n) { $this->nomClient = $n; }       // nom
    public function setEmailClient($e) { $this->emailClient = $e; }   // e-mail
    public function setTelephoneClient($t) { $this->telephoneClient = $t; } // téléphone
    public function setAdresseLivraison($a) { $this->adresseLivraison = $a; } // adresse
    public function setVille($v) { $this->ville = $v; }               // ville
    public function setModePaiement($m) { $this->modePaiement = $m; } // paiement
    public function setSousTotal($s) { $this->sousTotal = $s; $this->total = $s + $this->fraisLivraison; } // sous-total (le total suit)
    public function setFraisLivraison($f) { $this->fraisLivraison = $f; $this->total = $this->sousTotal + $f; } // frais (le total suit)
    public function setDateCommande($d) { $this->dateCommande = $d; } // date
    public function setStatutCommande($s) { $this->statutCommande = $s; } // statut

    // ---------- Ligne SQL -> objet ECommerce ----------
    public static function fromArray(array $l)
    {
        $c = new self();                                              // objet vide
        $c->setIdCommande((int) ($l['idCommande'] ?? 0));             // identifiant
        $c->setReference((string) ($l['reference'] ?? ''));           // référence
        $c->setNomClient((string) ($l['nomClient'] ?? ''));           // nom
        $c->setEmailClient((string) ($l['emailClient'] ?? ''));       // e-mail
        $c->setTelephoneClient((string) ($l['telephoneClient'] ?? '')); // téléphone
        $c->setAdresseLivraison((string) ($l['adresseLivraison'] ?? '')); // adresse
        $c->setVille((string) ($l['ville'] ?? ''));                   // ville
        $c->setModePaiement((string) ($l['modePaiement'] ?? ''));     // paiement
        $c->setFraisLivraison((float) ($l['fraisLivraison'] ?? 0));   // frais
        $c->setSousTotal((float) ($l['sousTotal'] ?? 0));             // sous-total
        $c->setDateCommande((string) ($l['dateCommande'] ?? ''));     // date
        $c->setStatutCommande((string) ($l['statutCommande'] ?? 'En attente')); // statut
        return $c;                                                    // objet rempli
    }
}

?>
