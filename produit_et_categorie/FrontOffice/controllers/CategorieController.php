<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../models/Categorie.php';

// Toutes les opérations sur la table categorie (CRUD)
class CategorieController
{
    // Liste des catégories avec le nombre de produits (visibles ou tous)
    public function listerCategories($recherche = '', $seulementVisibles = true)
    {
        $condition = $seulementVisibles ? 'AND p.visible = 1' : '';
        $sql = "SELECT c.*, COUNT(p.idProduit) AS nbProduits
                FROM categorie c
                LEFT JOIN produit p ON p.idCategorie = c.idCategorie $condition
                WHERE c.nom LIKE :q
                GROUP BY c.idCategorie
                ORDER BY c.idCategorie";
        $req = config::getConnexion()->prepare($sql);
        $req->execute(['q' => '%' . $recherche . '%']);
        return $req->fetchAll();
    }

    public function getCategorie($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT c.*, (SELECT COUNT(*) FROM produit p WHERE p.idCategorie = c.idCategorie) AS nbProduits
             FROM categorie c WHERE c.idCategorie = :id"
        );
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // Vérifie qu'aucune autre catégorie ne porte déjà ce nom
    public function nomExiste($nom, $idExclu = 0)
    {
        $req = config::getConnexion()->prepare(
            "SELECT COUNT(*) FROM categorie WHERE nom = :nom AND idCategorie <> :id"
        );
        $req->execute(['nom' => trim($nom), 'id' => $idExclu]);
        return $req->fetchColumn() > 0;
    }

    public function ajouterCategorie(Categorie $c)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO categorie (nom, description, image, couleur) VALUES (:nom, :descr, :img, :coul)"
        );
        $req->execute([
            'nom' => trim($c->getNom()), 'descr' => trim($c->getDescription()),
            'img' => $c->getImage(), 'coul' => $c->getCouleur()
        ]);
        return config::getConnexion()->lastInsertId();
    }

    public function modifierCategorie(Categorie $c)
    {
        $req = config::getConnexion()->prepare(
            "UPDATE categorie SET nom = :nom, description = :descr, image = :img, couleur = :coul
             WHERE idCategorie = :id"
        );
        $req->execute([
            'nom' => trim($c->getNom()), 'descr' => trim($c->getDescription()),
            'img' => $c->getImage(), 'coul' => $c->getCouleur(), 'id' => $c->getIdCategorie()
        ]);
    }

    // Une catégorie qui contient encore des produits ne peut pas être supprimée
    public function supprimerCategorie($id)
    {
        $categorie = $this->getCategorie($id);
        if (!$categorie) {
            return [false, "Catégorie introuvable."];
        }
        if ($categorie['nbProduits'] > 0) {
            return [false, "Impossible : « " . $categorie['nom'] . " » contient encore " . $categorie['nbProduits'] . " produit(s). Déplacez-les ou supprimez-les d'abord."];
        }
        config::getConnexion()->prepare("DELETE FROM categorie WHERE idCategorie = :id")->execute(['id' => $id]);
        return [true, "Catégorie « " . $categorie['nom'] . " » supprimée."];
    }

    public function compterCategories()
    {
        return config::getConnexion()->query("SELECT COUNT(*) FROM categorie")->fetchColumn();
    }
}

?>
