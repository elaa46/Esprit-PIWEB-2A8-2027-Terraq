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
    public function getProduit($idProduit)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM produit WHERE idProduit = :id");
        $req->execute(['id' => $idProduit]);
        return $req->fetch();                                         // le produit, ou false
    }

    // La commande existe-t-elle, et n'est-elle pas annulée ?
    public function commandeOuverte($idCommande)
    {
        $req = config::getConnexion()->prepare("SELECT COUNT(*) FROM commande WHERE idCommande = :id AND statutCommande <> 'Annulée'");
        $req->execute(['id' => $idCommande]);
        return $req->fetchColumn() > 0;
    }

    // Ajoute (ou enlève, si le nombre est négatif) des unités au stock d'un produit
    private function changerStock($idProduit, $nombre)
    {
        $req = config::getConnexion()->prepare("UPDATE produit SET stock = stock + :n WHERE idProduit = :p");
        $req->execute(['n' => $nombre, 'p' => $idProduit]);
    }

    // Recalcule le total de la commande après un changement sur ses ventes
    private function mettreAJourCommande($idCommande)
    {
        $ecommerceC = new ECommerceController();
        $ecommerceC->recalculerTotaux($idCommande);
    }

    // Listes pour les menus déroulants du formulaire
    public function commandesModifiables()
    {
        $req = config::getConnexion()->query(
            "SELECT idCommande, reference, nomClient FROM commande
             WHERE statutCommande <> 'Annulée' ORDER BY idCommande DESC"
        );
        return $req->fetchAll();
    }

    public function produitsVendables()
    {
        $req = config::getConnexion()->query(
            "SELECT p.idProduit, p.nom, p.prix, p.unite, p.stock, v.ferme FROM produit p
             JOIN vendeur v ON v.idVendeur = p.idVendeur WHERE p.actif = 1 ORDER BY p.nom"
        );
        return $req->fetchAll();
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
        if (!ctype_digit($quantite) || $quantite < 1) { // quantité entière >= 1
            $erreurs['quantite'] = "La quantité doit être un nombre entier supérieur à 0.";  // message d'erreur du champ « quantite »
        } elseif ($quantite > $stockDisponible && $statut !== 'Annulée') { // règle métier : pas plus que le stock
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
        $produit = $this->getProduit($idProduit);                     // prix et vendeur viennent de la base
        $vente = new Vente($idCommande, $idProduit, $produit['idVendeur'], $quantite, $produit['prix'], $statut);

        $db = config::getConnexion();
        $db->beginTransaction();                                      // vente + stock + totaux : tout ou rien
        $req = $db->prepare(
            "INSERT INTO vente (idCommande, idProduit, idVendeur, quantite, prixUnitaire, montant, statutVente)
             VALUES (:c, :p, :v, :q, :pu, :m, :s)"
        );
        $req->execute([
            'c' => $vente->getIdCommande(),
            'p' => $vente->getIdProduit(),
            'v' => $vente->getIdVendeur(),
            'q' => $vente->getQuantite(),
            'pu' => $vente->getPrixUnitaire(),
            'm' => $vente->getMontant(),
            's' => $vente->getStatutVente()
        ]);
        if ($statut !== 'Annulée') {                                  // le stock baisse
            $this->changerStock($idProduit, -$quantite);
        }
        $this->mettreAJourCommande($idCommande);
        $db->commit();
    }

    // ================= UPDATE =================
    // Modifie la quantité et le statut ; le stock est corrigé de la différence
    public function modifierVente($idVente, $quantite, $statut)
    {
        $ancienne = $this->getVente($idVente);

        // Combien d'unités la vente prenait au stock avant, et combien elle en prend maintenant ?
        // (une vente annulée n'en prend aucune)
        $avant = (int) $ancienne['quantite'];
        if ($ancienne['statutVente'] === 'Annulée') {
            $avant = 0;
        }
        $apres = $quantite;
        if ($statut === 'Annulée') {
            $apres = 0;
        }

        $vente = Vente::fromArray($ancienne);                         // ligne SQL -> objet
        $vente->setQuantite($quantite);                               // le montant est recalculé par le modèle
        $vente->setStatutVente($statut);

        $db = config::getConnexion();
        $db->beginTransaction();
        $this->changerStock($ancienne['idProduit'], $avant - $apres); // ex : 5 avant, 3 après : on rend 2 au stock
        $req = $db->prepare("UPDATE vente SET quantite = :q, montant = :m, statutVente = :s WHERE idVente = :id");
        $req->execute([
            'q' => $vente->getQuantite(),
            'm' => $vente->getMontant(),
            's' => $vente->getStatutVente(),
            'id' => $idVente
        ]);
        $this->mettreAJourCommande($ancienne['idCommande']);
        $db->commit();
    }

    // Changement rapide du statut depuis la liste
    public function changerStatutVente($idVente, $statut)
    {
        if (!in_array($statut, self::statuts())) {                    // statut inconnu
            return false;
        }
        $vente = $this->getVente($idVente);
        if (!$vente || $vente['statutVente'] === 'Annulée') {         // introuvable, ou annulée donc figée
            return false;
        }
        $this->modifierVente($idVente, (int) $vente['quantite'], $statut);
        return true;
    }

    // ================= DELETE =================
    public function supprimerVente($idVente)
    {
        $vente = $this->getVente($idVente);
        if (!$vente) {
            return false;
        }
        $db = config::getConnexion();
        $db->beginTransaction();
        if ($vente['statutVente'] !== 'Annulée') {                    // on rend les produits au stock
            $this->changerStock($vente['idProduit'], $vente['quantite']);
        }
        $req = $db->prepare("DELETE FROM vente WHERE idVente = :id");
        $req->execute(['id' => $idVente]);
        $this->mettreAJourCommande($vente['idCommande']);
        $db->commit();
        return true;
    }

    // ================= CLASSEMENTS ET STATISTIQUES =================

    // Règle métier avancée : classement des produits les plus vendus
    public function meilleuresVentes($limite)
    {
        $req = config::getConnexion()->query(
            "SELECT p.idProduit, p.nom, p.image, p.prix, p.unite, p.categorie, p.stock, p.bio, vd.ferme,
                    SUM(ve.quantite) AS totalVendu, SUM(ve.montant) AS chiffre
             FROM vente ve
             JOIN produit p ON p.idProduit = ve.idProduit
             JOIN vendeur vd ON vd.idVendeur = p.idVendeur
             WHERE ve.statutVente <> 'Annulée' AND p.actif = 1
             GROUP BY p.idProduit ORDER BY totalVendu DESC, chiffre DESC LIMIT " . (int) $limite
        );
        return $req->fetchAll();
    }

    public function meilleursVendeurs()
    {
        $req = config::getConnexion()->query(
            "SELECT vd.ferme, vd.ville, vd.nom, SUM(ve.montant) AS chiffre, COUNT(DISTINCT ve.idCommande) AS commandes
             FROM vente ve JOIN vendeur vd ON vd.idVendeur = ve.idVendeur
             WHERE ve.statutVente <> 'Annulée'
             GROUP BY vd.idVendeur ORDER BY chiffre DESC LIMIT 3"
        );
        return $req->fetchAll();
    }

    public function statistiquesVentes()
    {
        return [
            'nbVentes' => $this->lireNombre("SELECT COUNT(*) FROM vente WHERE statutVente <> 'Annulée'"),
            'articles' => $this->lireNombre("SELECT SUM(quantite) FROM vente WHERE statutVente <> 'Annulée'"),
            'aTraiter' => $this->lireNombre("SELECT COUNT(*) FROM vente WHERE statutVente = 'En attente'"),
            'nbVendeurs' => $this->lireNombre("SELECT COUNT(*) FROM vendeur"),
            'ruptures' => $this->lireNombre("SELECT COUNT(*) FROM produit WHERE actif = 1 AND stock = 0")
        ];
    }

    // Exécute une requête qui renvoie un seul nombre (COUNT ou SUM) ; vide = 0
    private function lireNombre($sql)
    {
        $req = config::getConnexion()->query($sql);
        return (int) $req->fetchColumn();
    }

    // Chiffre d'affaires des N derniers jours (graphique du tableau de bord)
    public function ventesParJour()
    {
        $req = config::getConnexion()->prepare(
            "SELECT SUM(montant) FROM vente WHERE statutVente <> 'Annulée' AND DATE(dateVente) = :jour"
        );
        $resultat = [];
        for ($i = 6; $i >= 0; $i--) {                                 // de il y a 6 jours jusqu'à aujourd'hui
            $jour = date('Y-m-d', strtotime("-$i day"));
            $req->execute(['jour' => $jour]);
            $resultat[] = ['jour' => $jour, 'chiffre' => (float) $req->fetchColumn()]; // jour sans vente : 0
        }
        return $resultat;
    }

    public function chiffreParCategorie()
    {
        $req = config::getConnexion()->query(
            "SELECT p.categorie, SUM(ve.montant) AS chiffre
             FROM vente ve JOIN produit p ON p.idProduit = ve.idProduit
             WHERE ve.statutVente <> 'Annulée'
             GROUP BY p.categorie ORDER BY chiffre DESC"
        );
        return $req->fetchAll();
    }
}

?>
