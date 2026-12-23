<?php
// =========================================================
// ProduitBoutiqueController : les offres (produits) vendues sur la boutique
// =========================================================

require_once __DIR__ . '/../../../config/boutique.php';                           // connexion PDO
require_once __DIR__ . '/../../../models/boutique/ProduitBoutique.php';                      // modèle Produit

class ProduitBoutiqueController
{
    // Règle d'affichage : à partir de ce stock, la carte produit affiche « Plus que N » (incite à commander)
    const STOCK_FAIBLE = 15;

    // Catégories possibles (identiques à l'ENUM de la table produit)
    public static function categories()
    {
        return ['Fruits', 'Légumes', 'Huiles & Miel', 'Céréales', 'Épicerie', 'Œufs & Laitiers'];
    }

    // Offres visibles par les clients, avec recherche, tri et filtre bio (jointure produit -> vendeur)
    public function listerOffres($recherche = '', $tri = 'recent', $bioSeulement = false, $categorie = '')
    {
        $sql = "SELECT p.*, v.ferme, v.ville
                FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
                WHERE p.actif = 1";                                   // seulement les offres publiées
        $params = [];  // tableau vide au départ

        if ($recherche !== '') {                                      // recherche dans le nom, la description ou la ferme
            $sql .= " AND (p.nom LIKE :q1 OR p.description LIKE :q2 OR v.ferme LIKE :q3)";
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $recherche . '%'; // 3 noms différents (requêtes préparées natives)
        }
        if ($bioSeulement) {
            $sql .= " AND p.bio = 1";                                 // filtre bio
        }
        if (in_array($categorie, self::categories(), true)) {         // filtre catégorie (seulement une valeur de la liste)
            $sql .= " AND p.categorie = :cat";
            $params['cat'] = $categorie;
        }

        switch ($tri) {                                               // valeurs fixes : pas d'injection possible
            case 'prix-asc':  $sql .= " ORDER BY p.prix ASC"; break;  // cas « prix-asc »
            case 'prix-desc': $sql .= " ORDER BY p.prix DESC"; break;  // cas « prix-desc »
            case 'nom':       $sql .= " ORDER BY p.nom ASC"; break;  // cas « nom »
            default:          $sql .= " ORDER BY p.stock = 0, p.dateAjout DESC, p.idProduit DESC"; // les ruptures à la fin
        }

        $req = config::getConnexion()->prepare($sql);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute($params);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    // Un produit avec sa ferme
    public function getProduit($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, v.ferme, v.ville, v.nom AS nomVendeur
             FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.idProduit = :id"
        );
        $req->execute(['id' => $id]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    // Quelques produits de la même catégorie (fiche produit)
    public function produitsSimilaires($categorie, $idExclu, $limite = 4)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.categorie = :cat AND p.idProduit <> :id AND p.actif = 1 AND p.stock > 0
             ORDER BY RAND() LIMIT " . (int) $limite
        );
        $req->execute(['cat' => $categorie, 'id' => $idExclu]);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    // Dernières offres en stock (accueil)
    public function nouveautes($limite = 8)
    {
        return config::getConnexion()->query(
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.actif = 1 AND p.stock > 0 ORDER BY p.dateAjout DESC, p.idProduit DESC LIMIT " . (int) $limite
        )->fetchAll();  // on récupère toutes les lignes
    }

    // ---------- Administration (modération des offres) ----------

    // Publier / retirer une offre sans la supprimer
    public function basculerActif($idProduit)
    {
        config::getConnexion()->prepare("UPDATE produit SET actif = 1 - actif WHERE idProduit = :id")
            ->execute(['id' => $idProduit]);                          // 1 <-> 0
    }

    public function supprimerProduit($idProduit)
    {
        config::getConnexion()->prepare("DELETE FROM produit WHERE idProduit = :id")
            ->execute(['id' => $idProduit]);                          // ses ventes partent aussi (ON DELETE CASCADE)
    }

    public function tousLesProduits()
    {
        return config::getConnexion()->query(
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             ORDER BY p.idProduit DESC"
        )->fetchAll();                                                // publiés et retirés
    }
}

?>
