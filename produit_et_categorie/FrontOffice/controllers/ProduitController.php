<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../models/Produit.php';

// Toutes les opérations sur la table produit (CRUD + recherche)
class ProduitController
{
    // Condition SQL "le produit est de saison pendant le mois :mois"
    private function conditionSaison()
    {
        return "((p.moisDebut <= p.moisFin AND :mois BETWEEN p.moisDebut AND p.moisFin)
              OR (p.moisDebut > p.moisFin AND (:mois2 >= p.moisDebut OR :mois3 <= p.moisFin)))";
    }

    // Recherche avec filtres. $filtres : q, categorie, tri, bio, saison, visibles (bool)
    public function listerProduits($filtres = [])
    {
        $sql = "SELECT p.*, c.nom AS nomCategorie, c.couleur
                FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
                WHERE 1 = 1";
        $params = [];

        if ($filtres['visibles'] ?? true) {
            $sql .= " AND p.visible = 1";
        }
        if (!empty($filtres['q'])) {
            $sql .= " AND (p.nom LIKE :q OR p.description LIKE :q OR p.origine LIKE :q)";
            $params['q'] = '%' . $filtres['q'] . '%';
        }
        if (!empty($filtres['categorie'])) {
            $sql .= " AND p.idCategorie = :cat";
            $params['cat'] = (int) $filtres['categorie'];
        }
        if (!empty($filtres['bio'])) {
            $sql .= " AND p.bio = 1";
        }
        if (!empty($filtres['saison'])) {
            $sql .= " AND " . $this->conditionSaison();
            $mois = (int) date('n');
            $params['mois'] = $mois;
            $params['mois2'] = $mois;
            $params['mois3'] = $mois;
        }
        if (($filtres['visibilite'] ?? '') === 'masques') {
            $sql .= " AND p.visible = 0";
        }

        switch ($filtres['tri'] ?? 'recent') {
            case 'prix-asc':  $sql .= " ORDER BY p.prix ASC"; break;
            case 'prix-desc': $sql .= " ORDER BY p.prix DESC"; break;
            case 'nom':       $sql .= " ORDER BY p.nom ASC"; break;
            case 'stock':     $sql .= " ORDER BY p.stock ASC"; break;
            default:          $sql .= " ORDER BY p.dateAjout DESC, p.idProduit DESC";
        }

        $req = config::getConnexion()->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    public function getProduit($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.idProduit = :id"
        );
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // Autres produits visibles de la même catégorie
    public function produitsSimilaires($idCategorie, $idExclu, $limite = 4)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.idCategorie = :cat AND p.idProduit <> :id AND p.visible = 1
             ORDER BY RAND() LIMIT " . (int) $limite
        );
        $req->execute(['cat' => $idCategorie, 'id' => $idExclu]);
        return $req->fetchAll();
    }

    public function derniersProduits($limite = 4, $seulementVisibles = true)
    {
        $condition = $seulementVisibles ? 'WHERE p.visible = 1' : '';
        return config::getConnexion()->query(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             $condition ORDER BY p.dateAjout DESC, p.idProduit DESC LIMIT " . (int) $limite
        )->fetchAll();
    }

    public function ajouterProduit(Produit $p)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO produit (idCategorie, nom, description, prix, unite, stock, image, origine, moisDebut, moisFin, bio, visible)
             VALUES (:cat, :nom, :descr, :prix, :unite, :stock, :img, :orig, :debut, :fin, :bio, :visible)"
        );
        $req->execute($this->parametres($p));
        return config::getConnexion()->lastInsertId();
    }

    public function modifierProduit(Produit $p)
    {
        $req = config::getConnexion()->prepare(
            "UPDATE produit SET idCategorie = :cat, nom = :nom, description = :descr, prix = :prix, unite = :unite,
             stock = :stock, image = :img, origine = :orig, moisDebut = :debut, moisFin = :fin, bio = :bio, visible = :visible
             WHERE idProduit = :id"
        );
        $params = $this->parametres($p);
        $params['id'] = $p->getIdProduit();
        $req->execute($params);
    }

    // Transforme un objet Produit en tableau de paramètres pour PDO
    private function parametres(Produit $p)
    {
        return [
            'cat' => $p->getIdCategorie(), 'nom' => trim($p->getNom()), 'descr' => trim($p->getDescription()),
            'prix' => $p->getPrix(), 'unite' => $p->getUnite(), 'stock' => $p->getStock(), 'img' => $p->getImage(),
            'orig' => trim($p->getOrigine()), 'debut' => $p->getMoisDebut(), 'fin' => $p->getMoisFin(),
            'bio' => $p->getBio(), 'visible' => $p->getVisible()
        ];
    }

    public function supprimerProduit($id)
    {
        config::getConnexion()->prepare("DELETE FROM produit WHERE idProduit = :id")->execute(['id' => $id]);
    }

    // Afficher / masquer un produit dans le catalogue
    public function basculerVisibilite($id)
    {
        config::getConnexion()->prepare("UPDATE produit SET visible = 1 - visible WHERE idProduit = :id")->execute(['id' => $id]);
    }

    // Chiffres pour le tableau de bord
    public function statistiques()
    {
        $db = config::getConnexion();
        return [
            'total'        => $db->query("SELECT COUNT(*) FROM produit")->fetchColumn(),
            'visibles'     => $db->query("SELECT COUNT(*) FROM produit WHERE visible = 1")->fetchColumn(),
            'bio'          => $db->query("SELECT COUNT(*) FROM produit WHERE bio = 1")->fetchColumn(),
            'ruptures'     => $db->query("SELECT COUNT(*) FROM produit WHERE stock = 0")->fetchColumn(),
            'valeurStock'  => $db->query("SELECT COALESCE(SUM(prix * stock), 0) FROM produit")->fetchColumn(),
            'prixMoyen'    => $db->query("SELECT COALESCE(AVG(prix), 0) FROM produit")->fetchColumn(),
        ];
    }

    public function stockFaible($seuil = 10)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.stock <= :seuil ORDER BY p.stock ASC"
        );
        $req->execute(['seuil' => $seuil]);
        return $req->fetchAll();
    }

    // Enregistre une photo envoyée (jpg, png, webp - 2 Mo max). Retourne [nomFichier, erreur]
    public function uploadImage($fichier)
    {
        if (empty($fichier['name'])) {
            return [null, null];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            return [null, "Erreur pendant l'envoi de l'image."];
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = mime_content_type($fichier['tmp_name']);
        if (!isset($types[$mime])) {
            return [null, "Format accepté : JPG, PNG ou WEBP."];
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {
            return [null, "L'image ne doit pas dépasser 2 Mo."];
        }
        // crée le dossier des images s'il n'existe pas encore
        if (!is_dir(IMG_DIR)) {
            mkdir(IMG_DIR, 0777, true);
        }
        $nom = 'upload-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $types[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], IMG_DIR . $nom)) {
            return [null, "Impossible d'enregistrer l'image sur le serveur."];
        }
        return [$nom, null];
    }

    // Images déjà présentes dans le dossier (galerie du formulaire)
    public static function galerie()
    {
        $images = [];
        // glob() sans GLOB_BRACE (compatible Windows / XAMPP) ; renvoie [] si le dossier n'existe pas
        foreach (glob(IMG_DIR . '*.*') ?: [] as $chemin) {
            $nom = basename($chemin);
            $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && !in_array($nom, ['hero.jpg', 'champ.jpg', 'semis.jpg'])) {
                $images[] = $nom;
            }
        }
        sort($images);
        return $images;
    }
}

?>
