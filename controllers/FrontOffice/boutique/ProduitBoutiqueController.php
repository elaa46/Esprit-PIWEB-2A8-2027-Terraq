<?php
// =========================================================
// ProduitBoutiqueController : les offres (produits) vendues sur la boutique
// =========================================================

require_once __DIR__ . '/../../../config/boutique.php';               // connexion PDO
require_once __DIR__ . '/../../../models/boutique/ProduitBoutique.php'; // modèle Produit

class ProduitBoutiqueController
{
    // Règle d'affichage : à partir de ce stock, la carte produit affiche « Plus que N » (incite à commander)
    const STOCK_FAIBLE = 15;

    // Nombre de produits gardés dans « Vus récemment »
    const NB_VUS = 4;

    // Catégories possibles (identiques à l'ENUM de la table produit)
    public static function categories()
    {
        return ['Fruits', 'Légumes', 'Huiles & Miel', 'Céréales', 'Épicerie', 'Œufs & Laitiers'];
    }

    // ================= LECTURE DES OFFRES (READ) =================

    // Offres visibles par les clients (jointure produit -> vendeur).
    // On part d'une requête simple, puis on ajoute une condition AND par filtre choisi.
    public function listerOffres($recherche, $tri, $bioSeulement, $categorie, $prixMax = '')
    {
        $sql = "SELECT p.*, v.ferme, v.ville
                FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
                WHERE p.actif = 1";                                   // seulement les offres publiées
        $params = [];                                                 // valeurs envoyées à part (anti injection SQL)

        if ($recherche !== '') {                                      // recherche dans le nom, la description ou la ferme
            $sql .= " AND (p.nom LIKE :q1 OR p.description LIKE :q2 OR v.ferme LIKE :q3)";
            $params['q1'] = '%' . $recherche . '%';
            $params['q2'] = '%' . $recherche . '%';
            $params['q3'] = '%' . $recherche . '%';
        }
        if ($bioSeulement) {                                          // filtre bio
            $sql .= " AND p.bio = 1";
        }
        if (in_array($categorie, self::categories())) {               // filtre catégorie (seulement une valeur de la liste)
            $sql .= " AND p.categorie = :cat";
            $params['cat'] = $categorie;
        }
        if ($prixMax !== '') {                                        // filtre prix maximum
            $sql .= " AND p.prix <= :prixMax";
            $params['prixMax'] = $prixMax;
        }

        switch ($tri) {                                               // valeurs fixes : pas d'injection possible
            case 'prix-asc':
                $sql .= " ORDER BY p.prix ASC";
                break;
            case 'prix-desc':
                $sql .= " ORDER BY p.prix DESC";
                break;
            case 'nom':
                $sql .= " ORDER BY p.nom ASC";
                break;
            default:                                                  // les plus récents, avec les ruptures à la fin
                $sql .= " ORDER BY p.stock = 0, p.dateAjout DESC, p.idProduit DESC";
        }

        $req = config::getConnexion()->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    // Un produit avec sa ferme (ou false s'il n'existe pas)
    public function getProduit($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, v.ferme, v.ville, v.nom AS nomVendeur
             FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.idProduit = :id"
        );
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // 4 produits de la même catégorie, au hasard (fiche produit)
    public function produitsSimilaires($categorie, $idExclu)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.categorie = :cat AND p.idProduit <> :id AND p.actif = 1 AND p.stock > 0
             ORDER BY RAND() LIMIT 4"
        );
        $req->execute(['cat' => $categorie, 'id' => $idExclu]);
        return $req->fetchAll();
    }

    // Les 8 dernières offres en stock (accueil)
    public function nouveautes()
    {
        $req = config::getConnexion()->query(
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.actif = 1 AND p.stock > 0
             ORDER BY p.dateAjout DESC, p.idProduit DESC LIMIT 8"
        );
        return $req->fetchAll();
    }

    // Les 3 chiffres affichés sur l'accueil
    public function chiffresAccueil()
    {
        $db = config::getConnexion();
        $offres = $db->query("SELECT COUNT(*) FROM produit WHERE actif = 1");
        $vendeurs = $db->query("SELECT COUNT(*) FROM vendeur");
        $commandes = $db->query("SELECT COUNT(*) FROM commande");
        return [
            'offres' => $offres->fetchColumn(),                       // fetchColumn() lit la seule valeur du résultat
            'vendeurs' => $vendeurs->fetchColumn(),
            'commandes' => $commandes->fetchColumn()
        ];
    }

    // ================= FAVORIS (gardés dans la session) =================
    // $_SESSION['favoris'] est une simple liste d'identifiants : [3, 12, 7]

    public static function estFavori($idProduit)
    {
        if (!isset($_SESSION['favoris'])) {                           // aucun favori pour l'instant
            return false;
        }
        return in_array($idProduit, $_SESSION['favoris']);
    }

    // Ajoute le produit aux favoris, ou l'enlève s'il y est déjà. Renvoie le message à afficher.
    public function basculerFavori($idProduit)
    {
        $produit = $this->getProduit($idProduit);
        if (!$produit) {
            return "Ce produit n'existe pas.";
        }
        if (!isset($_SESSION['favoris'])) {
            $_SESSION['favoris'] = [];
        }
        if (self::estFavori($idProduit)) {
            $nouvelleListe = [];
            foreach ($_SESSION['favoris'] as $id) {                   // on recopie tout sauf ce produit
                if ($id != $idProduit) {
                    $nouvelleListe[] = $id;
                }
            }
            $_SESSION['favoris'] = $nouvelleListe;
            return $produit['nom'] . " retiré des favoris.";
        }
        $_SESSION['favoris'][] = $idProduit;
        return $produit['nom'] . " ajouté aux favoris.";
    }

    public function listerFavoris()
    {
        return $this->produitsDeLaSession('favoris');
    }

    // ================= VUS RÉCEMMENT (gardés dans la session) =================

    // Met le produit en tête de la liste, sans doublon, et garde les derniers seulement
    public function noterVu($idProduit)
    {
        $liste = [$idProduit];                                        // le produit ouvert passe en premier
        if (isset($_SESSION['vus'])) {
            foreach ($_SESSION['vus'] as $id) {
                if ($id != $idProduit && count($liste) <= self::NB_VUS) {
                    $liste[] = $id;                                   // puis les anciens
                }
            }
        }
        $_SESSION['vus'] = $liste;
    }

    // Produits vus avant celui de la page
    public function listerVus($idExclu)
    {
        $resultat = [];
        foreach ($this->produitsDeLaSession('vus') as $p) {
            if ($p['idProduit'] != $idExclu) {
                $resultat[] = $p;
            }
        }
        return $resultat;
    }

    // Transforme une liste d'identifiants de la session en produits (ceux encore en vente)
    private function produitsDeLaSession($cle)
    {
        $produits = [];
        if (isset($_SESSION[$cle])) {
            foreach ($_SESSION[$cle] as $id) {
                $p = $this->getProduit($id);
                if ($p && $p['actif']) {
                    $produits[] = $p;
                }
            }
        }
        return $produits;
    }

    // ================= ADMINISTRATION (modération des offres) =================

    // Publier / retirer une offre sans la supprimer
    public function basculerActif($idProduit)
    {
        $req = config::getConnexion()->prepare("UPDATE produit SET actif = 1 - actif WHERE idProduit = :id"); // 1 <-> 0
        $req->execute(['id' => $idProduit]);
    }

    public function supprimerProduit($idProduit)
    {
        $req = config::getConnexion()->prepare("DELETE FROM produit WHERE idProduit = :id");
        $req->execute(['id' => $idProduit]);                          // ses ventes partent aussi (ON DELETE CASCADE)
    }

    // Toutes les offres, publiées ou non
    public function tousLesProduits()
    {
        $req = config::getConnexion()->query(
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             ORDER BY p.idProduit DESC"
        );
        return $req->fetchAll();
    }
}

?>
