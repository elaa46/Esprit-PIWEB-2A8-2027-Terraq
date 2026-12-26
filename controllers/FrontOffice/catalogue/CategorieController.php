<?php
// =========================================================
// CategorieController : toute la logique des catégories
// (requêtes SQL préparées, contrôle de saisie, règles métier)
// =========================================================

require_once __DIR__ . '/../../../config/catalogue.php';                           // connexion PDO + fonctions utiles
require_once __DIR__ . '/../../../models/catalogue/Categorie.php';                    // le modèle Categorie

class CategorieController
{
    // ---------- READ : liste des catégories + nombre de produits (jointure LEFT JOIN) ----------
    public function listerCategories($recherche = '', $seulementVisibles = true)
    {
        $condition = $seulementVisibles ? 'AND p.visible = 1' : '';    // côté site : on ne compte que les produits visibles
        $sql = "SELECT c.*, COUNT(p.idProduit) AS nbProduits
                FROM categorie c
                LEFT JOIN produit p ON p.idCategorie = c.idCategorie $condition
                WHERE c.nom LIKE :q
                GROUP BY c.idCategorie
                ORDER BY c.idCategorie";                              // LEFT JOIN : une catégorie vide apparaît quand même (0 produit)
        $req = config::getConnexion()->prepare($sql);                 // requête préparée
        $req->execute(['q' => '%' . $recherche . '%']);               // % = "n'importe quoi avant/après" pour la recherche
        return $req->fetchAll();                                      // toutes les lignes
    }

    // ---------- READ : une seule catégorie (avec son nombre de produits) ----------
    public function getCategorie($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT c.*, (SELECT COUNT(*) FROM produit p WHERE p.idCategorie = c.idCategorie) AS nbProduits
             FROM categorie c WHERE c.idCategorie = :id"
        );                                                            // sous-requête pour compter les produits
        $req->execute(['id' => $id]);                                 // on envoie l'id
        return $req->fetch();                                         // une ligne, ou false si elle n'existe pas
    }

    // ---------- Règle métier : deux catégories ne peuvent pas avoir le même nom ----------
    public function nomExiste($nom, $idExclu = 0)
    {
        $req = config::getConnexion()->prepare(
            "SELECT COUNT(*) FROM categorie WHERE nom = :nom AND idCategorie <> :id"
        );                                                            // <> : on ignore la catégorie en cours de modification
        $req->execute(['nom' => trim($nom), 'id' => $idExclu]);       // valeurs envoyées à part
        return $req->fetchColumn() > 0;                               // au moins une = le nom est déjà pris
    }

    // ---------- Contrôle de saisie côté serveur (PHP) ----------
    // Renvoie un tableau [champ => message]. Vide = la catégorie est valide.
    public function validerCategorie(Categorie $c)
    {
        $erreurs = [];                                                // pas d'erreur au départ
        $nom = trim($c->getNom());                                    // nom sans espaces autour
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 60) {            // mb_strlen compte bien les lettres accentuées
            $erreurs['nom'] = "Le nom doit contenir entre 3 et 60 caractères.";  // message d'erreur du champ « nom »
        } elseif (!preg_match("/^[\p{L}0-9 &'\-]+$/u", $nom)) {       // lettres (même accentuées), chiffres, espace, & ' -
            $erreurs['nom'] = "Le nom contient des caractères non autorisés.";  // message d'erreur du champ « nom »
        }
        if (mb_strlen(trim($c->getDescription())) < 10) {             // une vraie phrase, pas juste un mot
            $erreurs['description'] = "La description doit contenir au moins 10 caractères.";  // message d'erreur du champ « description »
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $c->getCouleur())) {   // format couleur #RRGGBB
            $erreurs['couleur'] = "Couleur invalide.";  // message d'erreur du champ « couleur »
        }
        return $erreurs;                                              // le tableau des erreurs
    }

    // ---------- CREATE ----------
    public function ajouterCategorie(Categorie $c)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO categorie (nom, description, image, couleur) VALUES (:nom, :descr, :img, :coul)"
        );                                                            // insertion préparée
        $req->execute([
            'nom' => trim($c->getNom()),                              // nom nettoyé
            'descr' => trim($c->getDescription()),                    // description nettoyée
            'img' => $c->getImage(),                                  // image
            'coul' => $c->getCouleur()                                // couleur
        ]);
        return config::getConnexion()->lastInsertId();                // id de la nouvelle catégorie
    }

    // ---------- UPDATE ----------
    public function modifierCategorie(Categorie $c)
    {
        $req = config::getConnexion()->prepare(
            "UPDATE categorie SET nom = :nom, description = :descr, image = :img, couleur = :coul
             WHERE idCategorie = :id"
        );                                                            // mise à jour préparée
        $req->execute([
            'nom' => trim($c->getNom()),                              // nouveau nom
            'descr' => trim($c->getDescription()),                    // nouvelle description
            'img' => $c->getImage(),                                  // nouvelle image
            'coul' => $c->getCouleur(),                               // nouvelle couleur
            'id' => $c->getIdCategorie()                              // quelle catégorie modifier
        ]);
    }

    // ---------- DELETE (avec règle métier) ----------
    // Une catégorie qui contient encore des produits ne peut pas être supprimée
    public function supprimerCategorie($id)
    {
        $categorie = $this->getCategorie($id);                        // on relit la catégorie
        if (!$categorie) {                                            // elle n'existe pas ?
            return [false, "Catégorie introuvable."];                 // [réussi ?, message]
        }
        if ($categorie['nbProduits'] > 0) {                           // il reste des produits dedans ?
            return [false, "Impossible : « " . $categorie['nom'] . " » contient encore " . $categorie['nbProduits']
                . " produit(s). Déplacez-les ou supprimez-les d'abord."];
        }
        config::getConnexion()->prepare("DELETE FROM categorie WHERE idCategorie = :id")->execute(['id' => $id]); // suppression
        return [true, "Catégorie « " . $categorie['nom'] . " » supprimée."]; // succès
    }

    // ---------- Petit chiffre pour le tableau de bord ----------
    public function compterCategories()
    {
        return config::getConnexion()->query("SELECT COUNT(*) FROM categorie")->fetchColumn(); // nombre total
    }
}

?>
