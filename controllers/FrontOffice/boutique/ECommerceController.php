<?php
// =========================================================
// ECommerceController : panier (en session) + commandes en ligne
// Entité "E-Commerce" = la commande. Elle est liée aux ventes par une jointure.
// =========================================================

require_once __DIR__ . '/../../../config/boutique.php';                           // connexion PDO + session
require_once __DIR__ . '/../../../models/boutique/ECommerce.php';                    // modèle de la commande
require_once __DIR__ . '/../../../models/boutique/Vente.php';                        // modèle de la vente (une ligne de commande)

class ECommerceController
{
    public function __construct()
    {
        if (!isset($_SESSION['panier'])) {                            // premier passage du visiteur
            $_SESSION['panier'] = [];                                 // panier vide : [idProduit => quantité]
        }
    }

    // ================= LISTES ET RÈGLES FIXES =================

    // Statuts possibles d'une commande (même liste que l'ENUM de la base)
    public static function statuts()
    {
        return ['En attente', 'Confirmée', 'Expédiée', 'Livrée', 'Annulée'];
    }

    // Modes de paiement acceptés (même liste que l'ENUM de la colonne commande.modePaiement)
    public static function modesPaiement()
    {
        return ['Carte bancaire', 'D17 / e-Dinar', 'Virement bancaire', 'Paiement à la livraison'];
    }

    // RIB de la boutique affiché pour le virement (exemple de démonstration, ce compte n'existe pas)
    const RIB_BOUTIQUE = '12 345 0001234567890 12';

    // Cartes de test proposées sur la page de paiement (simulation : aucune banque n'est contactée)
    public static function cartesDeTest()
    {
        return [
            ['marque' => 'Visa',       'numero' => '4242 4242 4242 4242', 'resultat' => 'Acceptée'],
            ['marque' => 'Mastercard', 'numero' => '5555 5555 5555 4444', 'resultat' => 'Acceptée'],
            ['marque' => 'Visa',       'numero' => '4000 0000 0000 0002', 'resultat' => 'Refusée par la banque'],
        ];
    }

    // ================= PRÉ-REMPLISSAGE DEPUIS LE COMPTE TERRAQ =================
    // Le client est déjà connecté : on reprend ses coordonnées au lieu de les lui redemander.
    // - nom, e-mail, téléphone, ville : compte commun (base terraq_utilisateurs)
    // - adresse : sa dernière commande dans la boutique (le compte n'a pas de champ adresse)
    // Renvoie toujours les 5 champs ; un champ inconnu vaut ''.
    public function coordonneesDuCompte()
    {
        $donnees = ['nomClient' => '', 'emailClient' => '', 'telephoneClient' => '', 'adresseLivraison' => '', 'ville' => ''];
        $compte = terraqCompte();                                     // compte connecté (ou null)
        if (!$compte) {
            return $donnees;                                          // visiteur : rien à pré-remplir
        }
        $donnees['nomClient'] = trim($compte['prenom'] . ' ' . $compte['nom']);
        $donnees['emailClient'] = $compte['email'];

        // 1. on reprend sa dernière commande (la plus récente est la première de la liste)
        $commandes = $this->commandesParEmail($compte['email']);
        if (count($commandes) > 0) {
            $donnees['telephoneClient'] = $commandes[0]['telephoneClient'];
            $donnees['adresseLivraison'] = $commandes[0]['adresseLivraison'];
            $donnees['ville'] = $commandes[0]['ville'];
        }

        // 2. le téléphone et la ville du compte sont prioritaires, s'ils sont remplis
        $req = terraqDbComptes()->prepare("SELECT telephone, ville FROM utilisateur WHERE idUtilisateur = :id");
        $req->execute(['id' => $compte['id']]);
        $utilisateur = $req->fetch();
        if ($utilisateur && $utilisateur['telephone'] != '') {
            $donnees['telephoneClient'] = $utilisateur['telephone'];
        }
        if ($utilisateur && $utilisateur['ville'] != '') {
            $donnees['ville'] = $utilisateur['ville'];
        }
        return $donnees;
    }

    // ================= PAIEMENT (simulation) =================
    // Vérifie les informations du mode choisi.
    // Renvoie ['erreurs' => [champ => message], 'resume' => texte affichable].
    // SÉCURITÉ : le numéro de carte, le CVV et le RIB ne sont JAMAIS enregistrés en base ni en session :
    // on garde seulement un résumé du type « Visa •••• 4242 » pour la page de confirmation.
    public function validerPaiement($mode, $post)
    {
        $erreurs = [];
        $resume = $mode;

        if ($mode === 'Carte bancaire') {
            $titulaire = $post['carteTitulaire'] ?? '';
            $numero = str_replace(' ', '', $post['carteNumero'] ?? ''); // on enlève les espaces
            $expiration = $post['carteExpiration'] ?? '';
            $cvv = trim($post['carteCvv'] ?? '');

            if (!self::nomValide($titulaire)) {
                $erreurs['carteTitulaire'] = "Nom du titulaire comme sur la carte (lettres seulement).";
            }
            if (!self::numeroCarteValide($numero)) {
                $erreurs['carteNumero'] = "Numéro de carte invalide (vérifiez les chiffres).";
            } elseif ($numero === '4000000000000002') {               // carte de test « refusée »
                $erreurs['carteNumero'] = "Paiement refusé par la banque. Essayez une autre carte.";
            }
            if (!self::expirationValide($expiration)) {
                $erreurs['carteExpiration'] = "Date invalide ou carte expirée (format MM/AA).";
            }
            if (!ctype_digit($cvv) || strlen($cvv) < 3 || strlen($cvv) > 4) {
                $erreurs['carteCvv'] = "Code de 3 chiffres au dos de la carte.";
            }
            if (empty($erreurs)) {
                $resume = self::marqueCarte($numero) . ' •••• ' . substr($numero, -4); // ex : Visa •••• 4242
            }
        }

        if ($mode === 'Virement bancaire') {
            $titulaire = $post['virementTitulaire'] ?? '';
            $rib = str_replace(' ', '', $post['virementRib'] ?? '');

            if (!self::nomValide($titulaire)) {
                $erreurs['virementTitulaire'] = "Nom du titulaire du compte (lettres seulement).";
            }
            if (!ctype_digit($rib) || strlen($rib) != 20) {
                $erreurs['virementRib'] = "Le RIB tunisien contient exactement 20 chiffres.";
            } else {
                $resume = 'Virement depuis le RIB •••• ' . substr($rib, -4);
            }
        }

        if ($mode === 'D17 / e-Dinar') {
            $tel = str_replace(' ', '', $post['d17Numero'] ?? '');

            if (!ctype_digit($tel) || strlen($tel) != 8) {
                $erreurs['d17Numero'] = "Numéro D17 : 8 chiffres (votre téléphone).";
            } else {
                $resume = 'D17 · demande envoyée au ' . substr($tel, 0, 2) . ' ••• ' . substr($tel, -3);
            }
        }

        return ['erreurs' => $erreurs, 'resume' => $resume];
    }

    // Un nom : 3 caractères minimum, avec seulement des lettres, des espaces, ' et -
    // (\p{L} veut dire « n'importe quelle lettre », même avec un accent)
    private static function nomValide($nom)
    {
        $nom = trim($nom);
        return mb_strlen($nom) >= 3 && preg_match("/^[\p{L} '\-]+$/u", $nom);
    }

    // Numéro de carte : 13 à 19 chiffres + calcul de contrôle (le même que dans validation.js).
    // Calcul : de droite à gauche, on double un chiffre sur deux, on additionne tout,
    // et le total doit être un multiple de 10. Il détecte les fautes de frappe.
    public static function numeroCarteValide($numero)
    {
        if (!ctype_digit($numero) || strlen($numero) < 13 || strlen($numero) > 19) {
            return false;
        }
        $somme = 0;
        $doubler = false;                                             // le dernier chiffre n'est pas doublé
        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $chiffre = (int) $numero[$i];
            if ($doubler) {
                $chiffre = $chiffre * 2;
                if ($chiffre > 9) {
                    $chiffre = $chiffre - 9;
                }
            }
            $somme = $somme + $chiffre;
            $doubler = !$doubler;                                     // une fois sur deux
        }
        return $somme % 10 == 0;
    }

    // Marque de la carte d'après ses premiers chiffres
    public static function marqueCarte($numero)
    {
        $premier = substr($numero, 0, 1);                             // 1er chiffre
        $deux = (int) substr($numero, 0, 2);                          // 2 premiers chiffres
        if ($premier == '4') {
            return 'Visa';
        }
        if (($deux >= 51 && $deux <= 55) || ($deux >= 22 && $deux <= 27)) {
            return 'Mastercard';
        }
        if ($deux == 34 || $deux == 37) {
            return 'American Express';
        }
        return 'Carte';
    }

    // Date MM/AA pas encore dépassée (une carte est valable jusqu'à la fin du mois indiqué)
    private static function expirationValide($valeur)
    {
        $valeur = str_replace(' ', '', $valeur);
        if (!preg_match('/^[0-9]{2}\/[0-9]{2}$/', $valeur)) {         // 2 chiffres / 2 chiffres
            return false;
        }
        $mois = (int) substr($valeur, 0, 2);
        $annee = 2000 + (int) substr($valeur, 3, 2);                  // 29 -> 2029
        if ($mois < 1 || $mois > 12) {
            return false;
        }
        if ($annee == date('Y')) {                                    // même année : on compare les mois
            return $mois >= date('n');
        }
        return $annee > date('Y');
    }

    // Règle métier : livraison gratuite dès 100 DT, sinon 7 DT (constantes dans config/boutique.php)
    public static function calculerFrais($sousTotal)
    {
        if ($sousTotal == 0 || $sousTotal >= SEUIL_LIVRAISON_GRATUITE) { // panier vide = pas de frais
            return 0;
        }
        return FRAIS_LIVRAISON;
    }

    // ================= PANIER (stocké dans la session) =================
    // $_SESSION['panier'] est un tableau [idProduit => quantité], par exemple [5 => 2, 8 => 1]

    // Ajoute un produit (sans dépasser le stock). Renvoie ['ok' => vrai ou faux, 'message' => texte]
    public function ajouterAuPanier($idProduit, $quantite)
    {
        $produit = $this->produitDisponible($idProduit);              // le produit existe, est publié et en stock ?
        if (!$produit) {
            return ['ok' => false, 'message' => "Ce produit n'est plus disponible."];
        }
        if ($quantite < 1) {
            $quantite = 1;
        }

        $actuelle = $_SESSION['panier'][$idProduit] ?? 0;             // quantité déjà dans le panier
        $nouvelle = $actuelle + $quantite;
        if ($nouvelle > $produit['stock']) {                          // règle : jamais plus que le stock
            $nouvelle = (int) $produit['stock'];
        }
        $_SESSION['panier'][$idProduit] = $nouvelle;                  // on enregistre

        if ($nouvelle == $actuelle) {                                 // rien n'a changé : stock déjà atteint
            return ['ok' => false, 'message' => "Stock maximum atteint pour " . $produit['nom'] . "."];
        }
        return ['ok' => true, 'message' => $produit['nom'] . " ajouté au panier."];
    }

    // Change la quantité d'une ligne (0 ou moins = on retire la ligne)
    public function modifierQuantite($idProduit, $quantite)
    {
        if ($quantite <= 0) {
            $this->retirerDuPanier($idProduit);
            return;
        }
        $produit = $this->produitDisponible($idProduit);              // on relit le stock à jour
        if ($produit) {
            if ($quantite > $produit['stock']) {                      // limité au stock
                $quantite = (int) $produit['stock'];
            }
            $_SESSION['panier'][$idProduit] = $quantite;
        }
    }

    public function retirerDuPanier($idProduit)
    {
        unset($_SESSION['panier'][$idProduit]);                       // on supprime la ligne
    }

    public function viderPanier()
    {
        $_SESSION['panier'] = [];
    }

    // Nombre d'articles : somme des quantités (pastille du panier)
    public function nombreArticles()
    {
        return array_sum($_SESSION['panier']);
    }

    // Contenu détaillé du panier avec les prix et stocks à jour
    public function contenuPanier()
    {
        $lignes = [];
        $sousTotal = 0;
        $req = config::getConnexion()->prepare(                       // préparée une fois, exécutée pour chaque produit
            "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
             WHERE p.idProduit = :id"
        );
        foreach ($_SESSION['panier'] as $idProduit => $quantite) {
            $req->execute(['id' => $idProduit]);
            $p = $req->fetch();
            if ($p) {                                                 // le produit existe toujours
                $p['quantite'] = $quantite;
                $p['totalLigne'] = $quantite * $p['prix'];            // prix x quantité
                $p['disponible'] = $p['actif'] && $p['stock'] >= $quantite; // encore commandable ?
                $sousTotal = $sousTotal + $p['totalLigne'];
                $lignes[] = $p;
            }
        }
        $frais = self::calculerFrais($sousTotal);                     // règle de livraison
        return [
            'lignes' => $lignes,
            'sousTotal' => $sousTotal,
            'frais' => $frais,
            'total' => $sousTotal + $frais
        ];
    }

    // Remet dans le panier les produits d'une ancienne commande du client (bouton « Commander à nouveau »).
    // Renvoie le nombre de produits ajoutés.
    public function commanderANouveau($reference, $email)
    {
        $commande = $this->getCommande($reference);
        if (!$commande || !$this->appartientAuClient($commande, $email)) { // seulement ses propres commandes
            return 0;
        }
        $nombre = 0;
        foreach ($this->lignesCommande($commande['idCommande']) as $ligne) {
            $resultat = $this->ajouterAuPanier($ligne['idProduit'], (int) $ligne['quantite']); // la règle du stock s'applique
            if ($resultat['ok']) {
                $nombre++;
            }
        }
        return $nombre;
    }

    // Le produit peut-il être vendu ? (publié et stock > 0)
    private function produitDisponible($idProduit)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM produit WHERE idProduit = :id AND actif = 1 AND stock > 0");
        $req->execute(['id' => $idProduit]);                          // requête préparée (anti injection SQL)
        return $req->fetch();                                         // la ligne, ou false
    }

    // ================= CONTRÔLE DE SAISIE (PHP) =================

    // Vérifie les champs du formulaire de commande. Renvoie [champ => message]
    public function validerFormulaire($d)
    {
        $erreurs = [];
        if (mb_strlen(trim($d['nomClient'])) < 3) {
            $erreurs['nomClient'] = "Entrez votre nom complet (3 caractères minimum).";
        } elseif (!self::nomValide($d['nomClient'])) {
            $erreurs['nomClient'] = "Le nom ne doit contenir que des lettres.";
        }
        if (!filter_var($d['emailClient'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['emailClient'] = "Adresse e-mail invalide.";
        }
        if (!preg_match('/^[0-9 ]{8,12}$/', $d['telephoneClient'])) { // 8 chiffres (espaces acceptés)
            $erreurs['telephoneClient'] = "Numéro de téléphone invalide (8 chiffres).";
        }
        if (mb_strlen(trim($d['adresseLivraison'])) < 5) {
            $erreurs['adresseLivraison'] = "Adresse trop courte.";
        }
        if (trim($d['ville']) === '') {
            $erreurs['ville'] = "Choisissez une ville.";
        }
        if (!in_array($d['modePaiement'], self::modesPaiement())) {   // paiement dans la liste
            $erreurs['modePaiement'] = "Choisissez un mode de paiement.";
        }
        return $erreurs;                                              // tableau vide = tout est bon
    }

    // ================= CREATE : passer commande depuis le panier =================
    // Crée la commande + une vente par produit + baisse le stock.
    // TRANSACTION : beginTransaction() ouvre un « brouillon », commit() l'enregistre,
    // rollBack() l'annule. Donc tout réussit, ou rien n'est enregistré.
    // Renvoie ['ok' => ..., 'reference' => ..., 'message' => ...]
    public function passerCommande($commande)
    {
        $db = config::getConnexion();
        $panier = $this->contenuPanier();                             // prix et stocks à jour
        if (empty($panier['lignes'])) {
            return ['ok' => false, 'reference' => '', 'message' => "Votre panier est vide."];
        }

        $db->beginTransaction();
        try {
            // 1. la commande (référence provisoire 'TMP', remplacée juste après)
            $req = $db->prepare(
                "INSERT INTO commande (reference, nomClient, emailClient, telephoneClient, adresseLivraison, ville,
                 modePaiement, sousTotal, fraisLivraison, total)
                 VALUES ('TMP', :nom, :email, :tel, :adr, :ville, :mode, :st, :frais, :total)"
            );
            $req->execute([
                'nom' => $commande->getNomClient(),
                'email' => $commande->getEmailClient(),
                'tel' => $commande->getTelephoneClient(),
                'adr' => $commande->getAdresseLivraison(),
                'ville' => $commande->getVille(),
                'mode' => $commande->getModePaiement(),
                'st' => $panier['sousTotal'],                         // les montants viennent du serveur, pas du formulaire
                'frais' => $panier['frais'],
                'total' => $panier['total']
            ]);
            $idCommande = $db->lastInsertId();                        // id de la nouvelle commande
            $reference = $this->donnerReference($idCommande);         // TQ-1004...

            // 2. pour chaque produit : on baisse le stock, puis on enregistre la vente
            $majStock = $db->prepare(
                "UPDATE produit SET stock = stock - :q WHERE idProduit = :id AND stock >= :q2 AND actif = 1"
            );
            $ajoutVente = $db->prepare(
                "INSERT INTO vente (idCommande, idProduit, idVendeur, quantite, prixUnitaire, montant)
                 VALUES (:c, :p, :v, :q, :pu, :m)"
            );
            foreach ($panier['lignes'] as $l) {
                $majStock->execute(['q' => $l['quantite'], 'q2' => $l['quantite'], 'id' => $l['idProduit']]);
                if ($majStock->rowCount() == 0) {                     // aucune ligne modifiée = stock insuffisant
                    throw new Exception("Stock insuffisant pour « " . $l['nom'] . " »."); // on saute au catch
                }
                $vente = new Vente($idCommande, $l['idProduit'], $l['idVendeur'], $l['quantite'], $l['prix']);
                $ajoutVente->execute([
                    'c' => $vente->getIdCommande(),
                    'p' => $vente->getIdProduit(),
                    'v' => $vente->getIdVendeur(),
                    'q' => $vente->getQuantite(),
                    'pu' => $vente->getPrixUnitaire(),
                    'm' => $vente->getMontant()
                ]);
            }
            $db->commit();                                            // tout a réussi : on enregistre
        } catch (Exception $e) {
            $db->rollBack();                                          // une erreur : on annule tout
            return ['ok' => false, 'reference' => '', 'message' => $e->getMessage()];
        }

        $this->viderPanier();
        $_SESSION['mesCommandes'][] = $reference;                     // pour la page de confirmation
        $_SESSION['emailClient'] = $commande->getEmailClient();       // pour « Mes commandes »
        return ['ok' => true, 'reference' => $reference, 'message' => ''];
    }

    // Donne à la commande sa référence lisible TQ-(1000 + id) : id 4 -> TQ-1004
    private function donnerReference($idCommande)
    {
        $reference = 'TQ-' . (1000 + $idCommande);
        $req = config::getConnexion()->prepare("UPDATE commande SET reference = :r WHERE idCommande = :id");
        $req->execute(['r' => $reference, 'id' => $idCommande]);
        return $reference;
    }

    // ================= READ =================

    // Une commande par sa référence (ou false)
    public function getCommande($reference)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM commande WHERE reference = :r");
        $req->execute(['r' => $reference]);
        return $req->fetch();
    }

    // Une commande par son identifiant (ou false)
    public function getCommandeParId($id)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM commande WHERE idCommande = :id");
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // Lignes d'une commande : jointure vente -> produit -> vendeur
    public function lignesCommande($idCommande)
    {
        $req = config::getConnexion()->prepare(
            "SELECT ve.*, p.nom, p.image, p.unite, vd.ferme
             FROM vente ve
             JOIN produit p ON p.idProduit = ve.idProduit
             JOIN vendeur vd ON vd.idVendeur = ve.idVendeur
             WHERE ve.idCommande = :id"
        );
        $req->execute(['id' => $idCommande]);
        return $req->fetchAll();
    }

    // Commandes d'un client avec leur nombre d'articles (jointure commande -> vente + SUM + GROUP BY)
    // LEFT JOIN : garde aussi une commande qui n'a pas encore de vente
    public function commandesParEmail($email)
    {
        $req = config::getConnexion()->prepare(
            "SELECT c.*, SUM(v.quantite) AS nbArticles
             FROM commande c LEFT JOIN vente v ON v.idCommande = c.idCommande
             WHERE c.emailClient = :e
             GROUP BY c.idCommande
             ORDER BY c.dateCommande DESC, c.idCommande DESC"
        );
        $req->execute(['e' => $email]);
        return $req->fetchAll();
    }

    // La commande a-t-elle été passée avec cet e-mail ? (majuscules et minuscules sans importance)
    private function appartientAuClient($commande, $email)
    {
        return strtolower($commande['emailClient']) === strtolower($email);
    }

    // Règle métier : le client peut annuler tant que la commande n'est pas expédiée
    public function annulerParClient($reference, $email)
    {
        $c = $this->getCommande($reference);
        if (!$c || !$this->appartientAuClient($c, $email)) {          // elle doit appartenir à ce client
            return false;
        }
        if ($c['statutCommande'] !== 'En attente' && $c['statutCommande'] !== 'Confirmée') { // déjà expédiée : trop tard
            return false;
        }
        return $this->changerStatut($c['idCommande'], 'Annulée');     // annulation (remet le stock)
    }

    // Règle métier : le client peut modifier sa livraison tant que la commande est « En attente »
    // Renvoie la commande, ou false si elle n'est plus modifiable
    public function commandeModifiableParClient($reference, $email)
    {
        $c = $this->getCommande($reference);
        if (!$c || !$this->appartientAuClient($c, $email)) {
            return false;                                             // pas sa commande
        }
        if ($c['statutCommande'] !== 'En attente') {
            return false;                                             // déjà confirmée par l'admin
        }
        return $c;
    }

    // UPDATE (client) : nouvelles coordonnées de livraison et mode de paiement.
    // Les montants et l'e-mail ne changent pas : ils ne viennent jamais du formulaire.
    // Renvoie les erreurs [champ => message] ; tableau vide = commande modifiée.
    public function modifierParClient($reference, $email, $d)
    {
        $c = $this->commandeModifiableParClient($reference, $email);  // contrôle d'accès + règle métier
        if (!$c) {
            return ['general' => "Cette commande ne peut plus être modifiée."];
        }
        $d['emailClient'] = $c['emailClient'];                        // l'e-mail reste celui de la commande
        $erreurs = $this->validerFormulaire($d);                      // même contrôle PHP qu'à la création
        if ($d['modePaiement'] === 'Carte bancaire' && $c['modePaiement'] !== 'Carte bancaire') {
            $erreurs['modePaiement'] = "Le paiement par carte se fait uniquement au moment de la commande.";
        }
        if (!empty($erreurs)) {
            return $erreurs;
        }
        $req = config::getConnexion()->prepare(
            "UPDATE commande SET nomClient = :nom, telephoneClient = :tel, adresseLivraison = :adr,
             ville = :ville, modePaiement = :mode
             WHERE idCommande = :id AND statutCommande = 'En attente'"
        );
        $req->execute([
            'nom' => trim($d['nomClient']),
            'tel' => trim($d['telephoneClient']),
            'adr' => trim($d['adresseLivraison']),
            'ville' => trim($d['ville']),
            'mode' => $d['modePaiement'],
            'id' => $c['idCommande']
        ]);
        return [];
    }

    // ================= ADMINISTRATION =================

    // Liste de toutes les commandes (filtre statut + recherche client / référence)
    public function toutesLesCommandes($statut = '', $recherche = '')
    {
        $sql = "SELECT c.*, SUM(v.quantite) AS nbArticles
                FROM commande c LEFT JOIN vente v ON v.idCommande = c.idCommande
                WHERE 1 = 1";                                         // 1 = 1 : permet d'ajouter des AND facilement
        $params = [];
        if ($statut !== '') {                                         // filtre statut
            $sql .= " AND c.statutCommande = :s";
            $params['s'] = $statut;
        }
        if ($recherche !== '') {                                      // recherche
            $sql .= " AND (c.reference LIKE :q1 OR c.nomClient LIKE :q2 OR c.emailClient LIKE :q3)";
            $params['q1'] = '%' . $recherche . '%';
            $params['q2'] = '%' . $recherche . '%';
            $params['q3'] = '%' . $recherche . '%';
        }
        $sql .= " GROUP BY c.idCommande ORDER BY c.dateCommande DESC, c.idCommande DESC"; // les plus récentes d'abord
        $req = config::getConnexion()->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    // Les 5 dernières commandes (tableau de bord)
    public function dernieresCommandes()
    {
        $req = config::getConnexion()->query("SELECT * FROM commande ORDER BY dateCommande DESC, idCommande DESC LIMIT 5");
        return $req->fetchAll();
    }

    // CREATE (admin) : commande saisie à la main (ex : commande par téléphone), sans produits au départ
    public function ajouterCommande($c)
    {
        $db = config::getConnexion();
        $req = $db->prepare(
            "INSERT INTO commande (reference, nomClient, emailClient, telephoneClient, adresseLivraison, ville, modePaiement,
             sousTotal, fraisLivraison, total, statutCommande)
             VALUES ('TMP', :nom, :email, :tel, :adr, :ville, :mode, 0, 0, 0, :statut)"
        );                                                            // les montants seront calculés à partir des ventes
        $req->execute([
            'nom' => $c->getNomClient(),
            'email' => $c->getEmailClient(),
            'tel' => $c->getTelephoneClient(),
            'adr' => $c->getAdresseLivraison(),
            'ville' => $c->getVille(),
            'mode' => $c->getModePaiement(),
            'statut' => $c->getStatutCommande()
        ]);
        $id = $db->lastInsertId();
        $this->donnerReference($id);                                  // référence TQ-...
        return $id;
    }

    // UPDATE (admin) : coordonnées du client et paiement (le statut passe par changerStatut())
    public function modifierCommande($c)
    {
        $req = config::getConnexion()->prepare(
            "UPDATE commande SET nomClient = :nom, emailClient = :email, telephoneClient = :tel,
             adresseLivraison = :adr, ville = :ville, modePaiement = :mode WHERE idCommande = :id"
        );
        $req->execute([
            'nom' => $c->getNomClient(),
            'email' => $c->getEmailClient(),
            'tel' => $c->getTelephoneClient(),
            'adr' => $c->getAdresseLivraison(),
            'ville' => $c->getVille(),
            'mode' => $c->getModePaiement(),
            'id' => $c->getIdCommande()
        ]);
    }

    // Recalcule sous-total, frais et total à partir des ventes non annulées (règle métier)
    public function recalculerTotaux($idCommande)
    {
        $db = config::getConnexion();
        $req = $db->prepare("SELECT SUM(montant) FROM vente WHERE idCommande = :id AND statutVente <> 'Annulée'");
        $req->execute(['id' => $idCommande]);
        $sousTotal = (float) $req->fetchColumn();                     // aucune vente : SUM vaut NULL, donc 0
        $frais = self::calculerFrais($sousTotal);                     // même règle que le panier

        $req = $db->prepare("UPDATE commande SET sousTotal = :st, fraisLivraison = :f, total = :t WHERE idCommande = :id");
        $req->execute(['st' => $sousTotal, 'f' => $frais, 't' => $sousTotal + $frais, 'id' => $idCommande]);
    }

    // UPDATE du statut : garde les ventes et le stock cohérents
    public function changerStatut($idCommande, $statut)
    {
        if (!in_array($statut, self::statuts())) {                    // statut inconnu : on refuse
            return false;
        }
        $commande = $this->getCommandeParId($idCommande);
        if (!$commande || $commande['statutCommande'] === 'Annulée') { // règle : une commande annulée reste annulée
            return false;
        }

        $db = config::getConnexion();
        $db->beginTransaction();                                      // plusieurs tables modifiées ensemble
        $req = $db->prepare("UPDATE commande SET statutCommande = :s WHERE idCommande = :id");
        $req->execute(['s' => $statut, 'id' => $idCommande]);

        if ($statut === 'Annulée') {                                  // annulation : on remet les produits en stock
            $majStock = $db->prepare("UPDATE produit SET stock = stock + :q WHERE idProduit = :p");
            foreach ($this->lignesCommande($idCommande) as $vente) {
                if ($vente['statutVente'] !== 'Annulée') {
                    $majStock->execute(['q' => $vente['quantite'], 'p' => $vente['idProduit']]);
                }
            }
            $req = $db->prepare("UPDATE vente SET statutVente = 'Annulée' WHERE idCommande = :id");
            $req->execute(['id' => $idCommande]);
        }
        if ($statut === 'Livrée') {                                   // livrée : les ventes aussi
            $req = $db->prepare("UPDATE vente SET statutVente = 'Livrée' WHERE idCommande = :id AND statutVente <> 'Annulée'");
            $req->execute(['id' => $idCommande]);
        }
        if ($statut === 'Confirmée' || $statut === 'Expédiée') {      // confirmée / expédiée : ventes confirmées
            $req = $db->prepare("UPDATE vente SET statutVente = 'Confirmée' WHERE idCommande = :id AND statutVente = 'En attente'");
            $req->execute(['id' => $idCommande]);
        }
        $db->commit();                                                // on enregistre le tout
        return true;
    }

    // DELETE : supprime la commande (ses ventes partent avec, grâce à ON DELETE CASCADE)
    public function supprimerCommande($idCommande)
    {
        $req = config::getConnexion()->prepare("DELETE FROM commande WHERE idCommande = :id");
        $req->execute(['id' => $idCommande]);
    }

    // ================= CHIFFRES DU TABLEAU DE BORD =================

    // Nombre de commandes dans un statut
    private function compterParStatut($statut)
    {
        $req = config::getConnexion()->prepare("SELECT COUNT(*) FROM commande WHERE statutCommande = :s");
        $req->execute(['s' => $statut]);
        return $req->fetchColumn();
    }

    public function statistiques()
    {
        $db = config::getConnexion();
        $req = $db->query("SELECT COUNT(*) FROM commande");
        $nbCommandes = $req->fetchColumn();

        // chiffre d'affaires et panier moyen, sans les commandes annulées
        $req = $db->query("SELECT SUM(total) AS chiffre, AVG(total) AS moyenne FROM commande WHERE statutCommande <> 'Annulée'");
        $montants = $req->fetch();

        $parStatut = [];                                              // [statut => nombre de commandes]
        foreach (self::statuts() as $statut) {
            $parStatut[$statut] = $this->compterParStatut($statut);
        }

        return [
            'nbCommandes' => $nbCommandes,
            'enAttente' => $parStatut['En attente'],
            'chiffre' => $montants['chiffre'],
            'panierMoyen' => $montants['moyenne'],
            'parStatut' => $parStatut
        ];
    }
}

?>
