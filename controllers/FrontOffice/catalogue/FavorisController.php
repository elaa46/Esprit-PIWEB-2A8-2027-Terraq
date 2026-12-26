<?php
// =========================================================
// FavorisController.php : FONCTIONNALITÉ AVANCÉE du module Catalogue
// Le visiteur met des produits en « favoris » (comme un cœur sur Instagram)
// Les favoris sont gardés dans la SESSION : pas besoin de compte ni de nouvelle table
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                           // connexion PDO + session

class FavorisController
{
    const MAX_FAVORIS = 10;                                           // règle métier : 10 favoris maximum

    // La liste des id des produits favoris, ex : [3, 7, 12]
    public function liste()
    {
        return $_SESSION['favoris'] ?? [];                            // vide si le visiteur n'a encore rien aimé
    }

    // Ce produit est-il déjà dans les favoris ?
    public function contient($idProduit)
    {
        return in_array((int) $idProduit, $this->liste(), true);      // in_array = « est-ce que la valeur est dans le tableau ? »
    }

    // Ajoute le produit s'il n'y est pas, l'enlève s'il y est déjà (comme un interrupteur)
    // Renvoie un message à afficher au visiteur
    public function basculer($idProduit)
    {
        $idProduit = (int) $idProduit;                                // on force un nombre entier
        $favoris = $this->liste();

        if ($this->contient($idProduit)) {                            // déjà en favori -> on l'enlève
            $favoris = array_values(array_diff($favoris, [$idProduit]));
            $message = "Produit retiré de vos favoris.";
        } elseif (count($favoris) >= self::MAX_FAVORIS) {             // règle métier : pas plus de 10
            return "Vous avez déjà " . self::MAX_FAVORIS . " favoris : retirez-en un d'abord.";
        } else {                                                      // pas encore en favori -> on l'ajoute
            $favoris[] = $idProduit;
            $message = "Produit ajouté à vos favoris.";
        }

        $_SESSION['favoris'] = $favoris;                              // on range la nouvelle liste dans la session
        return $message;
    }

    // Les produits favoris complets (nom, prix, image, catégorie) pour les afficher
    public function produits()
    {
        $ids = $this->liste();
        if (!$ids) {
            return [];                                                // aucun favori -> liste vide
        }
        $trous = implode(',', array_fill(0, count($ids), '?'));       // ex : "?,?,?" (un ? par produit)
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.idProduit IN ($trous) AND p.visible = 1"
        );                                                            // JOIN : on récupère aussi la catégorie
        $req->execute($ids);                                          // requête préparée : les id remplacent les ?
        return $req->fetchAll();
    }
}
