<?php
// =========================================================
// VenteController : CRUD des ventes + classements
// Une vente appartient à une commande (jointure vente.idCommande -> commande.idCommande)
// =========================================================

require_once __DIR__ . '/../../../config/boutique.php';                           // connexion PDO
require_once __DIR__ . '/../../../models/boutique/Vente.php';                        // modèle Vente
require_once __DIR__ . '/ECommerceController.php';                    // pour recalculer les totaux de la commande

class VenteController
{
    // Statuts possibles d'une vente (même liste que l'ENUM de la base)
    public static function statuts()
    {
        return ['En attente', 'Confirmée', 'Livrée', 'Annulée'];
    }

    // ================= READ =================

    // Toutes les ventes avec produit, vendeur et commande (3 jointures) + filtres
    public function toutesLesVentes($statut = '', $idVendeur = '', $idCommande = '')
    {
        $sql = "SELECT ve.*, p.nom, p.image, p.unite, vd.ferme, c.reference, c.nomClient
                FROM vente ve
                JOIN produit p ON p.idProduit = ve.idProduit
                JOIN vendeur vd ON vd.idVendeur = ve.idVendeur
                JOIN commande c ON c.idCommande = ve.idCommande
                WHERE 1 = 1";                                         // on ajoute les filtres ensuite
        $params = [];  // tableau vide au départ
        if ($statut !== '') {
            $sql .= " AND ve.statutVente = :s";                       // filtre statut
            $params['s'] = $statut;
        }
        if ($idVendeur !== '') {
            $sql .= " AND ve.idVendeur = :v";                         // filtre vendeur
            $params['v'] = (int) $idVendeur;
        }
        if ($idCommande !== '') {
            $sql .= " AND ve.idCommande = :c";                        // ventes d'une seule commande
            $params['c'] = (int) $idCommande;
        }
        $sql .= " ORDER BY ve.dateVente DESC, ve.idVente DESC";       // les plus récentes d'abord
        $req = config::getConnexion()->prepare($sql);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute($params);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    // Une vente (avec la référence de sa commande)
    public function getVente($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT ve.*, c.reference, c.statutCommande, p.nom FROM vente ve
             JOIN commande c ON c.idCommande = ve.idCommande
             JOIN produit p ON p.idProduit = ve.idProduit
             WHERE ve.idVente = :id"
        );
        $req->execute(['id' => $id]);  // on exécute la requête avec ses valeurs
        return $req->fetch();                                         // ligne ou false
    }

    // Produit avec son prix, son stock et son vendeur (pour créer une vente)
    private function getProduit($idProduit)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM produit WHERE idProduit = :id");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['id' => $idProduit]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    // Listes pour les menus déroulants du formulaire
    public function commandesModifiables()
    {
        return config::getConnexion()->query(
            "SELECT idCommande, reference, nomClient FROM commande WHERE statutCommande <> 'Annulée' ORDER BY idCommande DESC"
        )->fetchAll();                                                // on ne peut pas ajouter une vente à une commande annulée
    }

    public function produitsVendables()
    {
        return config::getConnexion()->query(
            "SELECT p.idProduit, p.nom, p.prix, p.unite, p.stock, v.ferme FROM produit p
             JOIN vendeur v ON v.idVendeur = p.idVendeur WHERE p.actif = 1 ORDER BY p.nom"
        )->fetchAll();                                                // seulement les offres publiées
    }

    // ================= CONTRÔLE DE SAISIE (PHP) =================
    // $stockDisponible = stock en base (+ ancienne quantité si on modifie une vente)
    public function validerVente($idCommande, $idProduit, $quantite, $statut, $stockDisponible)
    {
        $erreurs = [];  // pas d'erreur au départ
        if ($idCommande <= 0) {                                       // commande obligatoire (clé étrangère)
            $erreurs['idCommande'] = "Choisissez une commande.";  // message d'erreur du champ « idCommande »
        }
        if ($idProduit <= 0) {                                        // produit obligatoire
            $erreurs['idProduit'] = "Choisissez un produit.";  // message d'erreur du champ « idProduit »
        }
        if (!ctype_digit((string) $quantite) || (int) $quantite < 1) { // quantité entière >= 1
            $erreurs['quantite'] = "La quantité doit être un nombre entier supérieur à 0.";  // message d'erreur du champ « quantite »
        } elseif ((int) $quantite > $stockDisponible && $statut !== 'Annulée') { // règle métier : pas plus que le stock
            $erreurs['quantite'] = "Stock insuffisant : " . $stockDisponible . " disponible(s).";  // message d'erreur du champ « quantite »
        }
        if (!in_array($statut, self::statuts(), true)) {              // statut dans la liste
            $erreurs['statutVente'] = "Statut invalide.";  // message d'erreur du champ « statutVente »
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }

    // ================= CREATE =================
    // Ajoute une vente à une commande : prix et vendeur viennent du produit, le stock baisse
    public function ajouterVente($idCommande, $idProduit, $quantite, $statut)
    {
        $produit = $this->getProduit($idProduit);                     // produit choisi
        $vente = new Vente($idCommande, $idProduit, $produit['idVendeur'], (int) $quantite, $produit['prix'], $statut); // objet du modèle
        $db = config::getConnexion();
        $db->beginTransaction();                                      // vente + stock + totaux ensemble
        $db->prepare(
            "INSERT INTO vente (idCommande, idProduit, idVendeur, quantite, prixUnitaire, montant, statutVente)
             VALUES (:c, :p, :v, :q, :pu, :m, :s)"
        )->execute([
            'c' => $vente->getIdCommande(), 'p' => $vente->getIdProduit(), 'v' => $vente->getIdVendeur(),
            'q' => $vente->getQuantite(), 'pu' => $vente->getPrixUnitaire(), 'm' => $vente->getMontant(),
            's' => $vente->getStatutVente()
        ]);
        if ($statut !== 'Annulée') {                                  // une vente valide sort du stock
            $db->prepare("UPDATE produit SET stock = stock - :q WHERE idProduit = :p")
               ->execute(['q' => $vente->getQuantite(), 'p' => $idProduit]);  // on exécute la requête avec ses valeurs
        }
        (new ECommerceController())->recalculerTotaux($idCommande);   // la commande suit (sous-total, frais, total)
        $db->commit();  // on valide la transaction
    }

    // ================= UPDATE =================
    // Modifie la quantité et le statut ; le stock est corrigé de la différence
    public function modifierVente($idVente, $quantite, $statut)
    {
        $ancienne = $this->getVente($idVente);                        // vente avant modification
        $db = config::getConnexion();
        $db->beginTransaction();  // début de transaction : tout réussit ou rien n'est enregistré

        $avant = $ancienne['statutVente'] === 'Annulée' ? 0 : (int) $ancienne['quantite']; // quantité qui était sortie du stock
        $apres = $statut === 'Annulée' ? 0 : (int) $quantite;         // quantité qui sort maintenant
        $db->prepare("UPDATE produit SET stock = stock + :diff WHERE idProduit = :p")
           ->execute(['diff' => $avant - $apres, 'p' => $ancienne['idProduit']]); // on rend ou on retire la différence

        $vente = Vente::fromArray($ancienne);                         // objet à partir de la ligne
        $vente->setQuantite((int) $quantite);                         // le montant se recalcule dans le setter
        $vente->setStatutVente($statut);
        $db->prepare("UPDATE vente SET quantite = :q, montant = :m, statutVente = :s WHERE idVente = :id")
           ->execute(['q' => $vente->getQuantite(), 'm' => $vente->getMontant(), 's' => $vente->getStatutVente(), 'id' => $idVente]);  // on exécute la requête avec ses valeurs

        (new ECommerceController())->recalculerTotaux($ancienne['idCommande']); // totaux de la commande à jour
        $db->commit();  // on valide la transaction
    }

    // Changement rapide du statut depuis la liste
    public function changerStatutVente($idVente, $statut)
    {
        $vente = $this->getVente($idVente);
        if (!$vente || !in_array($statut, self::statuts(), true) || $vente['statutVente'] === 'Annulée') { // règle : annulée = définitif
            return false;  // échec
        }
        $this->modifierVente($idVente, $vente['quantite'], $statut);  // même logique de stock que la modification
        return true;  // réussite
    }

    // ================= DELETE =================
    public function supprimerVente($idVente)
    {
        $vente = $this->getVente($idVente);
        if (!$vente) {  // rien trouvé ?
            return false;  // échec
        }
        $db = config::getConnexion();
        $db->beginTransaction();  // début de transaction : tout réussit ou rien n'est enregistré
        if ($vente['statutVente'] !== 'Annulée') {                    // si la vente comptait, on rend le stock
            $db->prepare("UPDATE produit SET stock = stock + :q WHERE idProduit = :p")
               ->execute(['q' => $vente['quantite'], 'p' => $vente['idProduit']]);  // on exécute la requête avec ses valeurs
        }
        $db->prepare("DELETE FROM vente WHERE idVente = :id")->execute(['id' => $idVente]); // suppression
        (new ECommerceController())->recalculerTotaux($vente['idCommande']); // la commande suit
        $db->commit();  // on valide la transaction
        return true;  // réussite
    }

    // ================= CLASSEMENTS ET STATISTIQUES =================

    // Règle métier avancée : classement des produits les plus vendus
    public function meilleuresVentes($limite = 10)
    {
        return config::getConnexion()->query(
            "SELECT p.idProduit, p.nom, p.image, p.prix, p.unite, p.categorie, p.stock, p.bio, vd.ferme,
                    SUM(ve.quantite) AS totalVendu, SUM(ve.montant) AS chiffre
             FROM vente ve
             JOIN produit p ON p.idProduit = ve.idProduit
             JOIN vendeur vd ON vd.idVendeur = p.idVendeur
             WHERE ve.statutVente <> 'Annulée' AND p.actif = 1
             GROUP BY p.idProduit ORDER BY totalVendu DESC, chiffre DESC LIMIT " . (int) $limite
        )->fetchAll();                                                // GROUP BY : une ligne par produit
    }

    public function meilleursVendeurs($limite = 3)
    {
        return config::getConnexion()->query(
            "SELECT vd.ferme, vd.ville, vd.nom, SUM(ve.montant) AS chiffre, COUNT(DISTINCT ve.idCommande) AS commandes
             FROM vente ve JOIN vendeur vd ON vd.idVendeur = ve.idVendeur
             WHERE ve.statutVente <> 'Annulée'
             GROUP BY vd.idVendeur ORDER BY chiffre DESC LIMIT " . (int) $limite
        )->fetchAll();                                                // podium des fermes
    }

    public function statistiquesVentes()
    {
        $db = config::getConnexion();
        return [
            'nbVentes'   => $db->query("SELECT COUNT(*) FROM vente WHERE statutVente <> 'Annulée'")->fetchColumn(),         // ventes valides
            'articles'   => $db->query("SELECT COALESCE(SUM(quantite),0) FROM vente WHERE statutVente <> 'Annulée'")->fetchColumn(), // articles vendus
            'aTraiter'   => $db->query("SELECT COUNT(*) FROM vente WHERE statutVente = 'En attente'")->fetchColumn(),          // en attente
            'nbVendeurs' => $db->query("SELECT COUNT(*) FROM vendeur")->fetchColumn(),                                       // fermes
            'nbProduits' => $db->query("SELECT COUNT(*) FROM produit WHERE actif = 1")->fetchColumn(),                       // offres publiées
            'ruptures'   => $db->query("SELECT COUNT(*) FROM produit WHERE actif = 1 AND stock = 0")->fetchColumn(),         // ruptures
        ];
    }

    // Chiffre d'affaires des N derniers jours (graphique du tableau de bord)
    public function ventesParJour($jours = 7)
    {
        $req = config::getConnexion()->prepare(
            "SELECT DATE(dateVente) AS jour, SUM(montant) AS chiffre
             FROM vente WHERE statutVente <> 'Annulée' AND dateVente >= DATE_SUB(CURDATE(), INTERVAL :j DAY)
             GROUP BY DATE(dateVente)"
        );
        $req->bindValue('j', $jours - 1, PDO::PARAM_INT);             // bindValue + PARAM_INT : un vrai nombre
        $req->execute();  // on exécute la requête avec ses valeurs
        $parJour = $req->fetchAll(PDO::FETCH_KEY_PAIR);               // [date => chiffre]

        $resultat = [];  // tableau vide au départ
        for ($i = $jours - 1; $i >= 0; $i--) {                        // chaque jour, même sans vente (0)
            $date = date('Y-m-d', strtotime("-$i day"));
            $resultat[] = ['jour' => $date, 'chiffre' => (float) ($parJour[$date] ?? 0)];
        }
        return $resultat;
    }

    public function chiffreParCategorie()
    {
        return config::getConnexion()->query(
            "SELECT p.categorie, SUM(ve.montant) AS chiffre
             FROM vente ve JOIN produit p ON p.idProduit = ve.idProduit
             WHERE ve.statutVente <> 'Annulée'
             GROUP BY p.categorie ORDER BY chiffre DESC"
        )->fetchAll();                                                // barres horizontales du tableau de bord
    }
}

?>
