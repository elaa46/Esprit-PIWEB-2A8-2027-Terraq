<?php
// =========================================================
// ProduitController : toute la logique des produits
// CRUD + recherche + jointure avec la catégorie + règles métier
// =========================================================

require_once __DIR__ . '/../../../config/catalogue.php';                           // connexion PDO + fonctions utiles
require_once __DIR__ . '/../../../models/catalogue/Produit.php';                      // le modèle Produit

class ProduitController
{
    // ---------- Listes fixes utilisées par les formulaires ----------

    // Unités de vente proposées dans la liste déroulante
    public static function unites()
    {
        return ['kg', 'litre', 'pièce', 'botte', 'barquette', 'pot', 'plateau', 'sachet']; // valeurs autorisées
    }

    // ---------- Règle métier avancée : le produit est-il de saison ce mois-ci ? ----------
    // Gère aussi les saisons "à cheval" sur deux années (ex : novembre -> février)
    public static function estDeSaison($moisDebut, $moisFin, $mois)
    {
        if ($moisDebut <= $moisFin) {                                 // saison normale (ex : mars -> juin)
            return $mois >= $moisDebut && $mois <= $moisFin;          // le mois est entre les deux
        }
        return $mois >= $moisDebut || $mois <= $moisFin;              // saison d'hiver : après le début OU avant la fin
    }

    // Même règle, écrite en SQL pour filtrer directement dans la base
    private function conditionSaison()
    {
        return "((p.moisDebut <= p.moisFin AND :mois BETWEEN p.moisDebut AND p.moisFin)
              OR (p.moisDebut > p.moisFin AND (:mois2 >= p.moisDebut OR :mois3 <= p.moisFin)))"; // 3 paramètres : PDO natif interdit de réutiliser un nom
    }

    // ---------- READ : recherche avec filtres (jointure produit -> catégorie) ----------
    // $filtres : q (texte), categorie (id), tri, bio, saison, visibles (bool), visibilite
    public function listerProduits($filtres = [])
    {
        $sql = "SELECT p.*, c.nom AS nomCategorie, c.couleur
                FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
                WHERE 1 = 1";                                         // JOIN : on récupère aussi le nom et la couleur de la catégorie
        $params = [];                                                 // valeurs à envoyer à la requête

        if ($filtres['visibles'] ?? true) {                           // par défaut (site public)...
            $sql .= " AND p.visible = 1";                             // ...on cache les produits masqués
        }
        if (!empty($filtres['q'])) {                                  // recherche par texte
            $sql .= " AND (p.nom LIKE :q1 OR p.description LIKE :q2 OR p.origine LIKE :q3)"; // dans le nom, la description ou l'origine
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $filtres['q'] . '%'; // même texte pour les 3 champs
        }
        if (!empty($filtres['categorie'])) {                          // filtre par catégorie
            $sql .= " AND p.idCategorie = :cat";
            $params['cat'] = (int) $filtres['categorie'];             // (int) : on force un nombre
        }
        if (!empty($filtres['bio'])) {                                // seulement le bio
            $sql .= " AND p.bio = 1";
        }
        if (!empty($filtres['saison'])) {                             // seulement les produits de saison
            $sql .= " AND " . $this->conditionSaison();               // on ajoute la condition SQL de saison
            $mois = (int) date('n');                                  // mois actuel (1 à 12)
            $params['mois'] = $params['mois2'] = $params['mois3'] = $mois; // la même valeur 3 fois
        }
        if (($filtres['visibilite'] ?? '') === 'masques') {           // admin : voir uniquement les produits masqués
            $sql .= " AND p.visible = 0";
        }

        switch ($filtres['tri'] ?? 'recent') {                        // ordre d'affichage (valeurs fixes = pas d'injection)
            case 'prix-asc':  $sql .= " ORDER BY p.prix ASC"; break;  // du moins cher au plus cher
            case 'prix-desc': $sql .= " ORDER BY p.prix DESC"; break; // du plus cher au moins cher
            case 'nom':       $sql .= " ORDER BY p.nom ASC"; break;   // ordre alphabétique
            case 'stock':     $sql .= " ORDER BY p.stock ASC"; break; // stock le plus faible d'abord
            default:          $sql .= " ORDER BY p.dateAjout DESC, p.idProduit DESC"; // les plus récents d'abord
        }

        $req = config::getConnexion()->prepare($sql);                 // on prépare la requête complète
        $req->execute($params);                                       // on envoie les valeurs
        return $req->fetchAll();                                      // la liste des produits
    }

    // ---------- READ : un produit (avec sa catégorie) ----------
    public function getProduit($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.idProduit = :id"
        );                                                            // jointure sur la catégorie
        $req->execute(['id' => $id]);                                 // on envoie l'id
        return $req->fetch();                                         // la ligne, ou false
    }

    // ---------- READ : un produit VISIBLE à partir de son nom exact (utilisé par l'API, api.php) ----------
    // Le nom vient d'un autre module (la boutique) : requête préparée, jamais de concaténation.
    // On ne sélectionne que les colonnes utiles : ni le stock, ni le prix, ni les produits cachés.
    public function chercherParNom($nom)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.idProduit, p.nom, p.origine, p.bio, p.moisDebut, p.moisFin,
                    c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.nom = :nom AND p.visible = 1
             LIMIT 1"
        );                                                            // jointure produit -> catégorie
        $req->execute(['nom' => $nom]);                               // la valeur est envoyée à part (anti injection SQL)
        return $req->fetch();                                         // la ligne, ou false si aucun produit
    }

    // ---------- READ : autres produits visibles de la même catégorie ----------
    public function produitsSimilaires($idCategorie, $idExclu, $limite = 4)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.idCategorie = :cat AND p.idProduit <> :id AND p.visible = 1
             ORDER BY RAND() LIMIT " . (int) $limite
        );                                                            // RAND() : ordre au hasard ; (int) protège le LIMIT
        $req->execute(['cat' => $idCategorie, 'id' => $idExclu]);     // même catégorie, sauf le produit affiché
        return $req->fetchAll();                                      // jusqu'à 4 produits
    }

    // ---------- READ : derniers produits ajoutés ----------
    public function derniersProduits($limite = 4, $seulementVisibles = true)
    {
        $condition = $seulementVisibles ? 'WHERE p.visible = 1' : ''; // public : seulement les visibles
        return config::getConnexion()->query(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur
             FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             $condition ORDER BY p.dateAjout DESC, p.idProduit DESC LIMIT " . (int) $limite
        )->fetchAll();                                                // pas de valeur venant de l'utilisateur ici
    }

    // ---------- Contrôle de saisie côté serveur (PHP) ----------
    public function validerProduit(Produit $p)
    {
        $erreurs = [];                                                // pas d'erreur au départ
        if (mb_strlen(trim($p->getNom())) < 3 || mb_strlen(trim($p->getNom())) > 100) { // longueur du nom
            $erreurs['nom'] = "Le nom doit contenir entre 3 et 100 caractères.";  // message d'erreur du champ « nom »
        }
        if (empty($p->getIdCategorie())) {                            // catégorie obligatoire (c'est la jointure)
            $erreurs['idCategorie'] = "Choisissez une catégorie.";  // message d'erreur du champ « idCategorie »
        }
        if (mb_strlen(trim($p->getDescription())) < 10) {             // description assez longue
            $erreurs['description'] = "La description doit contenir au moins 10 caractères.";  // message d'erreur du champ « description »
        }
        if (!is_numeric($p->getPrix()) || $p->getPrix() <= 0) {       // prix = nombre positif
            $erreurs['prix'] = "Le prix doit être un nombre supérieur à 0.";  // message d'erreur du champ « prix »
        } elseif ($p->getPrix() > 10000) {                            // garde-fou contre les fautes de frappe
            $erreurs['prix'] = "Le prix semble trop élevé (10 000 DT maximum).";  // message d'erreur du champ « prix »
        }
        if (!ctype_digit((string) $p->getStock())) {                  // stock = entier positif (que des chiffres)
            $erreurs['stock'] = "Le stock doit être un nombre entier positif.";  // message d'erreur du champ « stock »
        }
        if (!in_array($p->getUnite(), self::unites(), true)) {        // unité dans la liste autorisée
            $erreurs['unite'] = "Unité invalide.";  // message d'erreur du champ « unite »
        }
        if (mb_strlen(trim($p->getOrigine())) < 2) {                  // région renseignée
            $erreurs['origine'] = "Indiquez la région d'origine.";  // message d'erreur du champ « origine »
        }
        if ($p->getMoisDebut() < 1 || $p->getMoisDebut() > 12 || $p->getMoisFin() < 1 || $p->getMoisFin() > 12) { // mois valides
            $erreurs['saison'] = "Choisissez les mois de début et de fin de saison.";  // message d'erreur du champ « saison »
        }
        return $erreurs;                                              // le tableau des erreurs
    }

    // ---------- CREATE ----------
    public function ajouterProduit(Produit $p)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO produit (idCategorie, nom, description, prix, unite, stock, image, origine, moisDebut, moisFin, bio, visible)
             VALUES (:cat, :nom, :descr, :prix, :unite, :stock, :img, :orig, :debut, :fin, :bio, :visible)"
        );                                                            // insertion préparée
        $req->execute($this->parametres($p));                         // valeurs tirées de l'objet
        return config::getConnexion()->lastInsertId();                // id du nouveau produit
    }

    // ---------- UPDATE ----------
    public function modifierProduit(Produit $p)
    {
        $req = config::getConnexion()->prepare(
            "UPDATE produit SET idCategorie = :cat, nom = :nom, description = :descr, prix = :prix, unite = :unite,
             stock = :stock, image = :img, origine = :orig, moisDebut = :debut, moisFin = :fin, bio = :bio, visible = :visible
             WHERE idProduit = :id"
        );                                                            // mise à jour préparée
        $params = $this->parametres($p);                              // les mêmes valeurs que pour l'ajout...
        $params['id'] = $p->getIdProduit();                           // ...plus l'id du produit à modifier
        $req->execute($params);                                       // exécution
    }

    // Transforme un objet Produit en tableau de paramètres pour PDO
    private function parametres(Produit $p)
    {
        return [
            'cat' => $p->getIdCategorie(),                            // catégorie
            'nom' => trim($p->getNom()),                              // nom
            'descr' => trim($p->getDescription()),                    // description
            'prix' => $p->getPrix(),                                  // prix
            'unite' => $p->getUnite(),                                // unité
            'stock' => $p->getStock(),                                // stock
            'img' => $p->getImage(),                                  // image
            'orig' => trim($p->getOrigine()),                         // origine
            'debut' => $p->getMoisDebut(),                            // début de saison
            'fin' => $p->getMoisFin(),                                // fin de saison
            'bio' => $p->getBio(),                                    // bio
            'visible' => $p->getVisible()                             // visible
        ];
    }

    // ---------- DELETE ----------
    public function supprimerProduit($id)
    {
        config::getConnexion()->prepare("DELETE FROM produit WHERE idProduit = :id")->execute(['id' => $id]); // suppression préparée
    }

    // ---------- Afficher / masquer un produit dans le catalogue ----------
    public function basculerVisibilite($id)
    {
        config::getConnexion()->prepare("UPDATE produit SET visible = 1 - visible WHERE idProduit = :id")->execute(['id' => $id]); // 1 devient 0, 0 devient 1
    }

    // ---------- Chiffres pour le tableau de bord ----------
    public function statistiques()
    {
        $db = config::getConnexion();                                 // raccourci
        return [
            'total'       => $db->query("SELECT COUNT(*) FROM produit")->fetchColumn(),                 // tous les produits
            'visibles'    => $db->query("SELECT COUNT(*) FROM produit WHERE visible = 1")->fetchColumn(), // affichés sur le site
            'bio'         => $db->query("SELECT COUNT(*) FROM produit WHERE bio = 1")->fetchColumn(),   // produits bio
            'ruptures'    => $db->query("SELECT COUNT(*) FROM produit WHERE stock = 0")->fetchColumn(), // stock à zéro
            'valeurStock' => $db->query("SELECT COALESCE(SUM(prix * stock), 0) FROM produit")->fetchColumn(), // valeur du stock
            'prixMoyen'   => $db->query("SELECT COALESCE(AVG(prix), 0) FROM produit")->fetchColumn(),   // prix moyen
        ];                                                            // COALESCE : 0 au lieu de NULL si la table est vide
    }

    // ---------- Règle métier : alerte stock faible ----------
    public function stockFaible($seuil = 10)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.*, c.nom AS nomCategorie, c.couleur FROM produit p JOIN categorie c ON c.idCategorie = p.idCategorie
             WHERE p.stock <= :seuil ORDER BY p.stock ASC"
        );                                                            // produits sous le seuil, les plus urgents d'abord
        $req->execute(['seuil' => $seuil]);                           // seuil = 10 par défaut
        return $req->fetchAll();                                      // la liste à réapprovisionner
    }

    // ---------- Upload d'une image (jpg, png, webp - 2 Mo max). Renvoie [nomFichier, erreur] ----------
    public function uploadImage($fichier)
    {
        if (empty($fichier['name'])) {                                // aucun fichier choisi
            return [null, null];                                      // pas d'image, pas d'erreur
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {                    // problème pendant l'envoi
            return [null, "Erreur pendant l'envoi de l'image."];
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']; // types autorisés -> extension
        $mime = mime_content_type($fichier['tmp_name']);              // on lit le VRAI type du fichier (pas son nom)
        if (!isset($types[$mime])) {                                  // type non autorisé
            return [null, "Format accepté : JPG, PNG ou WEBP."];
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {                     // plus de 2 Mo
            return [null, "L'image ne doit pas dépasser 2 Mo."];
        }
        $nom = 'upload-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $types[$mime]; // nom unique choisi par nous
        move_uploaded_file($fichier['tmp_name'], IMG_DIR . $nom);     // on range le fichier dans assets/img
        return [$nom, null];                                          // nom du fichier, pas d'erreur
    }

    // ---------- Images déjà présentes (galerie du formulaire) ----------
    public static function galerie()
    {
        $images = [];                                                 // liste vide au départ
        foreach (glob(IMG_DIR . '*.{jpg,jpeg,png,webp}', GLOB_BRACE) as $chemin) { // tous les fichiers image du dossier
            $nom = basename($chemin);                                 // juste le nom du fichier
            if (!in_array($nom, ['hero.jpg', 'champ.jpg', 'semis.jpg'])) { // on cache les grandes photos de décor
                $images[] = $nom;                                     // on garde les autres
            }
        }
        sort($images);                                                // ordre alphabétique
        return $images;                                               // la galerie
    }
}

?>
