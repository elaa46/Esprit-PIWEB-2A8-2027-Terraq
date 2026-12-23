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
    public function coordonneesDuCompte()
    {
        $compte = function_exists('terraqCompte') ? terraqCompte() : null;    // compte connecté (ou null)
        if (!$compte) {
            return [];                                                        // visiteur : rien à pré-remplir
        }
        $donnees = [
            'nomClient' => trim($compte['prenom'] . ' ' . $compte['nom']),
            'emailClient' => $compte['email'],
        ];
        $req = terraqDbComptes()->prepare("SELECT telephone, ville FROM utilisateur WHERE idUtilisateur = :id");
        $req->execute(['id' => $compte['id']]);                               // requête préparée
        $u = $req->fetch() ?: [];
        $derniere = $this->commandesParEmail($compte['email'])[0] ?? [];     // dernière commande (la plus récente)

        // le compte d'abord ; s'il est vide, la dernière commande
        $donnees['telephoneClient'] = ($u['telephone'] ?? '') ?: ($derniere['telephoneClient'] ?? '');
        $donnees['ville'] = ($u['ville'] ?? '') ?: ($derniere['ville'] ?? '');
        $donnees['adresseLivraison'] = $derniere['adresseLivraison'] ?? '';
        return array_filter($donnees, fn($v) => $v !== '');                   // on garde seulement ce qui est connu
    }

    // ================= PAIEMENT (simulation) =================
    // Vérifie les informations du mode choisi. Renvoie [erreurs, résumé affichable].
    // SÉCURITÉ : le numéro de carte, le CVV et le RIB ne sont JAMAIS enregistrés en base ni en session :
    // on garde seulement un résumé du type « Visa •••• 4242 » pour la page de confirmation.
    public function validerPaiement($mode, array $p)
    {
        $erreurs = [];
        $resume = $mode;
        if ($mode === 'Carte bancaire') {
            $numero = preg_replace('/\D/', '', $p['carteNumero'] ?? '');      // on garde seulement les chiffres
            if (!preg_match("/^[\p{L} '\-]{3,}$/u", trim($p['carteTitulaire'] ?? ''))) {
                $erreurs['carteTitulaire'] = "Nom du titulaire comme sur la carte (lettres seulement).";
            }
            if (strlen($numero) < 13 || strlen($numero) > 19 || !self::luhn($numero)) {
                $erreurs['carteNumero'] = "Numéro de carte invalide (vérifiez les chiffres).";
            } elseif ($numero === '4000000000000002') {                       // carte de test « refusée »
                $erreurs['carteNumero'] = "Paiement refusé par la banque. Essayez une autre carte.";
            }
            if (!self::expirationValide($p['carteExpiration'] ?? '')) {
                $erreurs['carteExpiration'] = "Date invalide ou carte expirée (format MM/AA).";
            }
            if (!preg_match('/^[0-9]{3,4}$/', trim($p['carteCvv'] ?? ''))) {
                $erreurs['carteCvv'] = "Code de 3 chiffres au dos de la carte.";
            }
            if (!$erreurs) {
                $resume = self::marqueCarte($numero) . ' •••• ' . substr($numero, -4); // ex : Visa •••• 4242
            }
        } elseif ($mode === 'Virement bancaire') {
            if (!preg_match("/^[\p{L} '\-]{3,}$/u", trim($p['virementTitulaire'] ?? ''))) {
                $erreurs['virementTitulaire'] = "Nom du titulaire du compte (lettres seulement).";
            }
            $rib = preg_replace('/\s/', '', $p['virementRib'] ?? '');
            if (!preg_match('/^[0-9]{20}$/', $rib)) {
                $erreurs['virementRib'] = "Le RIB tunisien contient exactement 20 chiffres.";
            } else {
                $resume = 'Virement depuis le RIB •••• ' . substr($rib, -4);
            }
        } elseif ($mode === 'D17 / e-Dinar') {
            $tel = preg_replace('/\s/', '', $p['d17Numero'] ?? '');
            if (!preg_match('/^[0-9]{8}$/', $tel)) {
                $erreurs['d17Numero'] = "Numéro D17 : 8 chiffres (votre téléphone).";
            } else {
                $resume = 'D17 · demande envoyée au ' . substr($tel, 0, 2) . ' ••• ' . substr($tel, -3);
            }
        }
        return [$erreurs, $resume];
    }

    // Algorithme de Luhn : somme de contrôle des numéros de carte (même calcul que validation.js)
    public static function luhn($numero)
    {
        $somme = 0;
        $chiffres = strrev($numero);                                          // on lit de droite à gauche
        for ($i = 0; $i < strlen($chiffres); $i++) {
            $c = (int) $chiffres[$i];
            if ($i % 2 === 1) {                                               // un chiffre sur deux est doublé
                $c *= 2;
                if ($c > 9) $c -= 9;                                          // 16 -> 7
            }
            $somme += $c;
        }
        return $somme % 10 === 0;                                             // valide si multiple de 10
    }

    // Marque de la carte d'après ses premiers chiffres
    public static function marqueCarte($numero)
    {
        if (preg_match('/^4/', $numero)) return 'Visa';
        if (preg_match('/^(5[1-5]|2[2-7])/', $numero)) return 'Mastercard';
        if (preg_match('/^3[47]/', $numero)) return 'American Express';
        return 'Carte';
    }

    // Date MM/AA pas encore dépassée (une carte est valable jusqu'à la fin du mois indiqué)
    private static function expirationValide($valeur)
    {
        if (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', trim($valeur), $m)) {
            return false;
        }
        $finDuMois = mktime(0, 0, 0, (int) $m[1] + 1, 1, 2000 + (int) $m[2]); // 1er jour du mois suivant
        return $finDuMois > time();
    }

    // Règle métier : livraison gratuite dès 100 DT, sinon 7 DT (constantes dans config.php)
    public static function calculerFrais($sousTotal)
    {
        return ($sousTotal >= SEUIL_LIVRAISON_GRATUITE || $sousTotal == 0) ? 0 : FRAIS_LIVRAISON; // panier vide = pas de frais
    }

    // ================= PANIER (stocké dans la session) =================

    // Ajoute un produit (sans dépasser le stock). Renvoie [réussi ?, message]
    public function ajouterAuPanier($idProduit, $quantite = 1)
    {
        $produit = $this->produitDisponible($idProduit);              // le produit existe, est publié et en stock ?
        if (!$produit) {  // rien trouvé ?
            return [false, "Ce produit n'est plus disponible."];
        }
        $actuelle = $_SESSION['panier'][$idProduit] ?? 0;             // quantité déjà dans le panier
        $nouvelle = min($actuelle + max(1, (int) $quantite), (int) $produit['stock']); // règle : jamais plus que le stock
        $_SESSION['panier'][$idProduit] = $nouvelle;                  // on enregistre

        if ($nouvelle == $actuelle) {                                 // rien n'a changé : stock atteint
            return [false, "Stock maximum atteint pour " . $produit['nom'] . "."];
        }
        return [true, $produit['nom'] . " ajouté au panier."];        // succès
    }

    // Change la quantité d'une ligne (0 ou moins = on retire la ligne)
    public function modifierQuantite($idProduit, $quantite)
    {
        $quantite = (int) $quantite;                                  // on force un entier
        if ($quantite <= 0) {
            $this->retirerDuPanier($idProduit);                       // quantité nulle : on enlève
            return;
        }
        $produit = $this->produitDisponible($idProduit);              // on relit le stock à jour
        if ($produit) {
            $_SESSION['panier'][$idProduit] = min($quantite, (int) $produit['stock']); // limité au stock
        }
    }

    public function retirerDuPanier($idProduit)
    {
        unset($_SESSION['panier'][$idProduit]);                       // on supprime la ligne
    }

    public function viderPanier()
    {
        $_SESSION['panier'] = [];                                     // panier vide
    }

    public function nombreArticles()
    {
        return array_sum($_SESSION['panier']);                        // somme des quantités (pastille du panier)
    }

    // Contenu détaillé du panier avec les prix et stocks à jour (jointure produit -> vendeur)
    public function contenuPanier()
    {
        $lignes = [];                                                 // lignes du panier
        $sousTotal = 0;                                               // total des produits
        if (!empty($_SESSION['panier'])) {
            $ids = array_map('intval', array_keys($_SESSION['panier'])); // ids forcés en entiers (pas d'injection possible)
            $req = config::getConnexion()->query(
                "SELECT p.*, v.ferme FROM produit p JOIN vendeur v ON v.idVendeur = p.idVendeur
                 WHERE p.idProduit IN (" . implode(',', $ids) . ")"
            );                                                        // tous les produits du panier en une requête
            foreach ($req->fetchAll() as $p) {  // on récupère toutes les lignes
                $qte = $_SESSION['panier'][$p['idProduit']];          // quantité choisie
                $p['quantite'] = $qte;                                // on l'ajoute à la ligne
                $p['totalLigne'] = $qte * $p['prix'];                 // prix x quantité
                $p['disponible'] = $p['actif'] && $p['stock'] >= $qte; // encore commandable ?
                $sousTotal += $p['totalLigne'];                       // on additionne
                $lignes[] = $p;                                       // on garde la ligne
            }
        }
        $frais = self::calculerFrais($sousTotal);                     // règle de livraison
        return [
            'lignes' => $lignes,                                      // détail
            'sousTotal' => $sousTotal,                                // produits
            'frais' => $frais,                                        // livraison
            'total' => $sousTotal + $frais                            // à payer
        ];
    }

    // Le produit peut-il être vendu ? (publié et stock > 0)
    private function produitDisponible($idProduit)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM produit WHERE idProduit = :id AND actif = 1 AND stock > 0");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['id' => $idProduit]);                          // requête préparée
        return $req->fetch();                                         // ligne ou false
    }

    // ================= CONTRÔLE DE SAISIE (PHP) =================

    // Vérifie les champs du formulaire de commande. Renvoie [champ => message]
    public function validerFormulaire($d)
    {
        $erreurs = [];                                                // pas d'erreur au départ
        if (mb_strlen(trim($d['nomClient'] ?? '')) < 3) {             // nom complet
            $erreurs['nomClient'] = "Entrez votre nom complet (3 caractères minimum).";  // message d'erreur du champ « nomClient »
        } elseif (!preg_match("/^[\p{L} '\-]+$/u", trim($d['nomClient']))) { // seulement des lettres, espaces, ' et -
            $erreurs['nomClient'] = "Le nom ne doit contenir que des lettres.";  // message d'erreur du champ « nomClient »
        }
        if (!filter_var($d['emailClient'] ?? '', FILTER_VALIDATE_EMAIL)) { // e-mail
            $erreurs['emailClient'] = "Adresse e-mail invalide.";  // message d'erreur du champ « emailClient »
        }
        if (!preg_match('/^[0-9 ]{8,12}$/', $d['telephoneClient'] ?? '')) { // 8 chiffres (espaces acceptés)
            $erreurs['telephoneClient'] = "Numéro de téléphone invalide (8 chiffres).";  // message d'erreur du champ « telephoneClient »
        }
        if (mb_strlen(trim($d['adresseLivraison'] ?? '')) < 5) {      // adresse
            $erreurs['adresseLivraison'] = "Adresse trop courte.";  // message d'erreur du champ « adresseLivraison »
        }
        if (trim($d['ville'] ?? '') === '') {                         // ville obligatoire
            $erreurs['ville'] = "Choisissez une ville.";  // message d'erreur du champ « ville »
        }
        if (!in_array($d['modePaiement'] ?? '', self::modesPaiement(), true)) { // paiement dans la liste
            $erreurs['modePaiement'] = "Choisissez un mode de paiement.";  // message d'erreur du champ « modePaiement »
        }
        return $erreurs;                                              // tableau des erreurs
    }

    // ================= CREATE : passer commande depuis le panier =================
    // Crée la commande + une vente par produit + baisse le stock, le tout dans une transaction
    public function passerCommande(ECommerce $commande)
    {
        $db = config::getConnexion();                                 // connexion
        $panier = $this->contenuPanier();                             // panier à jour
        if (empty($panier['lignes'])) {
            return [false, "Votre panier est vide."];
        }

        try {  // on essaie...
            $db->beginTransaction();                                  // tout réussit, ou rien n'est enregistré

            $req = $db->prepare(
                "INSERT INTO commande (reference, nomClient, emailClient, telephoneClient, adresseLivraison, ville,
                 modePaiement, sousTotal, fraisLivraison, total)
                 VALUES ('TMP', :nom, :email, :tel, :adr, :ville, :mode, :st, :frais, :total)"
            );                                                        // référence provisoire, remplacée juste après
            $req->execute([
                'nom' => $commande->getNomClient(), 'email' => $commande->getEmailClient(),
                'tel' => $commande->getTelephoneClient(), 'adr' => $commande->getAdresseLivraison(),
                'ville' => $commande->getVille(), 'mode' => $commande->getModePaiement(),
                'st' => $panier['sousTotal'], 'frais' => $panier['frais'], 'total' => $panier['total']
            ]);                                                       // les montants viennent du serveur, pas du formulaire
            $idCommande = $db->lastInsertId();                        // id de la nouvelle commande
            $reference = $this->donnerReference($idCommande);         // TQ-1004...

            $majStock = $db->prepare(
                "UPDATE produit SET stock = stock - :q WHERE idProduit = :id AND stock >= :q2 AND actif = 1"
            );                                                        // on baisse le stock seulement s'il suffit
            $insVente = $db->prepare(
                "INSERT INTO vente (idCommande, idProduit, idVendeur, quantite, prixUnitaire, montant)
                 VALUES (:c, :p, :v, :q, :pu, :m)"
            );                                                        // une vente par produit du panier

            foreach ($panier['lignes'] as $l) {                       // pour chaque produit du panier
                $majStock->execute(['q' => $l['quantite'], 'q2' => $l['quantite'], 'id' => $l['idProduit']]);  // on exécute la requête avec ses valeurs
                if ($majStock->rowCount() === 0) {                    // aucune ligne modifiée = stock insuffisant
                    throw new Exception("Stock insuffisant pour « " . $l['nom'] . " ».");  // on déclenche une erreur
                }
                $vente = new Vente($idCommande, $l['idProduit'], $l['idVendeur'], $l['quantite'], $l['prix']); // objet du modèle
                $insVente->execute([
                    'c' => $vente->getIdCommande(), 'p' => $vente->getIdProduit(), 'v' => $vente->getIdVendeur(),
                    'q' => $vente->getQuantite(), 'pu' => $vente->getPrixUnitaire(), 'm' => $vente->getMontant()
                ]);
            }

            $db->commit();                                            // on valide tout
            $this->viderPanier();                                     // panier vidé après l'achat

            $_SESSION['mesCommandes'][] = $reference;                 // pour "Mes commandes"
            $_SESSION['emailClient'] = $commande->getEmailClient();   // on retient l'e-mail du client

            return [true, $reference];                                // succès + référence
        } catch (Exception $e) {  // ...et si une erreur arrive
            $db->rollBack();                                          // on annule tout ce qui a été fait
            return [false, $e->getMessage()];                         // message d'erreur
        }
    }

    // Donne à la commande sa référence lisible TQ-(1000 + id)
    private function donnerReference($idCommande)
    {
        $reference = 'TQ-' . (1000 + $idCommande);                    // ex : id 4 -> TQ-1004
        config::getConnexion()->prepare("UPDATE commande SET reference = :r WHERE idCommande = :id")
            ->execute(['r' => $reference, 'id' => $idCommande]);      // on l'enregistre
        return $reference;
    }

    // ================= READ =================

    public function getCommande($reference)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM commande WHERE reference = :r"); // par référence
        $req->execute(['r' => $reference]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    public function getCommandeParId($id)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM commande WHERE idCommande = :id"); // par identifiant
        $req->execute(['id' => $id]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    // Lignes d'une commande : jointure vente -> produit -> vendeur
    public function lignesCommande($idCommande)
    {
        $req = config::getConnexion()->prepare(
            "SELECT ve.*, p.nom, p.image, p.unite, vd.ferme
             FROM vente ve JOIN produit p ON p.idProduit = ve.idProduit
             JOIN vendeur vd ON vd.idVendeur = ve.idVendeur
             WHERE ve.idCommande = :id"
        );                                                            // 3 tables reliées par leurs clés
        $req->execute(['id' => $idCommande]);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    // Commandes d'un client (page "Mes commandes" et "Mon espace")
    public function commandesParEmail($email)
    {
        $req = config::getConnexion()->prepare(
            "SELECT c.*, (SELECT SUM(quantite) FROM vente WHERE idCommande = c.idCommande) AS nbArticles
             FROM commande c WHERE c.emailClient = :e ORDER BY c.dateCommande DESC"
        );                                                            // sous-requête : nombre d'articles
        $req->execute(['e' => $email]);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    // Règle métier : le client peut annuler tant que la commande n'est pas expédiée
    public function annulerParClient($reference, $email)
    {
        $c = $this->getCommande($reference);                          // on relit la commande
        if (!$c || strcasecmp($c['emailClient'], $email) !== 0) {     // elle doit appartenir à ce client
            return false;  // échec
        }
        if (!in_array($c['statutCommande'], ['En attente', 'Confirmée'], true)) { // déjà expédiée : trop tard
            return false;  // échec
        }
        $this->changerStatut($c['idCommande'], 'Annulée');            // annulation (remet le stock)
        return true;  // réussite
    }

    // Règle métier : le client peut modifier sa livraison tant que la commande est « En attente »
    // (une fois confirmée par l'admin, on ne touche plus à l'adresse ni au paiement)
    public function commandeModifiableParClient($reference, $email)
    {
        $c = $this->getCommande($reference);                          // on relit la commande en base
        if (!$c || strcasecmp($c['emailClient'], $email) !== 0) {     // elle doit appartenir à ce client
            return false;  // pas sa commande
        }
        return $c['statutCommande'] === 'En attente' ? $c : false;   // seulement si elle n'est pas encore confirmée
    }

    // UPDATE (client) : nouvelles coordonnées de livraison et mode de paiement
    // Les montants et l'e-mail ne changent pas : ils ne viennent jamais du formulaire
    public function modifierParClient($reference, $email, array $d)
    {
        $c = $this->commandeModifiableParClient($reference, $email);  // contrôle d'accès + règle métier
        if (!$c) {
            return [false, ["general" => "Cette commande ne peut plus être modifiée."]];  // trop tard ou pas sa commande
        }
        $d['emailClient'] = $c['emailClient'];                        // l'e-mail reste celui de la commande
        $erreurs = $this->validerFormulaire($d);                      // même contrôle PHP qu'à la création
        if (($d['modePaiement'] ?? '') === 'Carte bancaire' && $c['modePaiement'] !== 'Carte bancaire') {
            $erreurs['modePaiement'] = "Le paiement par carte se fait uniquement au moment de la commande."; // pas de carte saisie ici
        }
        if ($erreurs) {
            return [false, $erreurs];  // on renvoie les erreurs champ par champ
        }
        $req = config::getConnexion()->prepare(
            "UPDATE commande SET nomClient = :nom, telephoneClient = :tel, adresseLivraison = :adr,
             ville = :ville, modePaiement = :mode
             WHERE idCommande = :id AND statutCommande = 'En attente'"
        );                                                            // requête préparée (anti injection SQL)
        $req->execute([
            'nom' => trim($d['nomClient']), 'tel' => trim($d['telephoneClient']),
            'adr' => trim($d['adresseLivraison']), 'ville' => trim($d['ville']),
            'mode' => $d['modePaiement'], 'id' => $c['idCommande']
        ]);                                                           // on exécute avec les valeurs
        return [true, []];  // réussite
    }

    // ================= ADMINISTRATION =================

    // Liste de toutes les commandes (filtre statut + recherche client / référence)
    public function toutesLesCommandes($statut = '', $recherche = '')
    {
        $sql = "SELECT c.*, (SELECT SUM(quantite) FROM vente WHERE idCommande = c.idCommande) AS nbArticles
                FROM commande c WHERE 1 = 1";                         // 1 = 1 : permet d'ajouter des AND facilement
        $params = [];  // tableau vide au départ
        if ($statut !== '') {
            $sql .= " AND c.statutCommande = :s";                     // filtre statut
            $params['s'] = $statut;
        }
        if ($recherche !== '') {
            $sql .= " AND (c.reference LIKE :q1 OR c.nomClient LIKE :q2 OR c.emailClient LIKE :q3)"; // recherche
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $recherche . '%';
        }
        $sql .= " ORDER BY c.dateCommande DESC";                      // les plus récentes d'abord
        $req = config::getConnexion()->prepare($sql);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute($params);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    public function dernieresCommandes($limite = 5)
    {
        return config::getConnexion()->query(
            "SELECT * FROM commande ORDER BY dateCommande DESC LIMIT " . (int) $limite
        )->fetchAll();                                                // tableau de bord
    }

    // CREATE (admin) : commande saisie à la main (ex : commande par téléphone), sans produits au départ
    public function ajouterCommande(ECommerce $c)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO commande (reference, nomClient, emailClient, telephoneClient, adresseLivraison, ville, modePaiement,
             sousTotal, fraisLivraison, total, statutCommande)
             VALUES ('TMP', :nom, :email, :tel, :adr, :ville, :mode, 0, 0, 0, :statut)"
        );                                                            // les montants seront calculés à partir des ventes
        $req->execute([
            'nom' => trim($c->getNomClient()), 'email' => trim($c->getEmailClient()), 'tel' => trim($c->getTelephoneClient()),
            'adr' => trim($c->getAdresseLivraison()), 'ville' => $c->getVille(), 'mode' => $c->getModePaiement(),
            'statut' => $c->getStatutCommande()
        ]);
        $id = config::getConnexion()->lastInsertId();                 // nouvel id
        $this->donnerReference($id);                                  // référence TQ-...
        return $id;
    }

    // UPDATE (admin) : coordonnées du client et paiement (le statut passe par changerStatut())
    public function modifierCommande(ECommerce $c)
    {
        config::getConnexion()->prepare(
            "UPDATE commande SET nomClient = :nom, emailClient = :email, telephoneClient = :tel,
             adresseLivraison = :adr, ville = :ville, modePaiement = :mode WHERE idCommande = :id"
        )->execute([
            'nom' => trim($c->getNomClient()), 'email' => trim($c->getEmailClient()), 'tel' => trim($c->getTelephoneClient()),
            'adr' => trim($c->getAdresseLivraison()), 'ville' => $c->getVille(), 'mode' => $c->getModePaiement(),
            'id' => $c->getIdCommande()
        ]);                                                           // mise à jour préparée
    }

    // Recalcule sous-total, frais et total à partir des ventes non annulées (règle métier)
    public function recalculerTotaux($idCommande)
    {
        $db = config::getConnexion();
        $req = $db->prepare("SELECT COALESCE(SUM(montant), 0) FROM vente WHERE idCommande = :id AND statutVente <> 'Annulée'");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['id' => $idCommande]);  // on exécute la requête avec ses valeurs
        $sousTotal = (float) $req->fetchColumn();                     // somme des ventes valides
        $frais = self::calculerFrais($sousTotal);                     // même règle que le panier
        $db->prepare("UPDATE commande SET sousTotal = :st, fraisLivraison = :f, total = :t WHERE idCommande = :id")
           ->execute(['st' => $sousTotal, 'f' => $frais, 't' => $sousTotal + $frais, 'id' => $idCommande]);  // on exécute la requête avec ses valeurs
    }

    // UPDATE du statut : garde les ventes et le stock cohérents
    public function changerStatut($idCommande, $statut)
    {
        if (!in_array($statut, self::statuts(), true)) {              // statut inconnu : on ignore
            return false;  // échec
        }
        $db = config::getConnexion();
        $req = $db->prepare("SELECT statutCommande FROM commande WHERE idCommande = :id");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['id' => $idCommande]);  // on exécute la requête avec ses valeurs
        $ancien = $req->fetchColumn();                                // statut actuel
        if ($ancien === false || $ancien === 'Annulée') {             // règle : une commande annulée reste annulée
            return false;  // échec
        }

        $db->beginTransaction();                                      // plusieurs tables modifiées ensemble
        $db->prepare("UPDATE commande SET statutCommande = :s WHERE idCommande = :id")
           ->execute(['s' => $statut, 'id' => $idCommande]);         // nouveau statut

        if ($statut === 'Annulée') {                                  // annulation : on remet les produits en stock
            $db->prepare(
                "UPDATE produit p JOIN vente v ON v.idProduit = p.idProduit
                 SET p.stock = p.stock + v.quantite
                 WHERE v.idCommande = :id AND v.statutVente <> 'Annulée'"
            )->execute(['id' => $idCommande]);  // on exécute la requête avec ses valeurs
            $db->prepare("UPDATE vente SET statutVente = 'Annulée' WHERE idCommande = :id")
               ->execute(['id' => $idCommande]);                      // toutes les ventes sont annulées
        } elseif ($statut === 'Livrée') {                             // livrée : les ventes aussi
            $db->prepare("UPDATE vente SET statutVente = 'Livrée' WHERE idCommande = :id AND statutVente <> 'Annulée'")
               ->execute(['id' => $idCommande]);  // on exécute la requête avec ses valeurs
        } elseif ($statut === 'Confirmée' || $statut === 'Expédiée') { // confirmée / expédiée : ventes confirmées
            $db->prepare("UPDATE vente SET statutVente = 'Confirmée' WHERE idCommande = :id AND statutVente = 'En attente'")
               ->execute(['id' => $idCommande]);  // on exécute la requête avec ses valeurs
        }
        $db->commit();                                                // on valide
        return true;  // réussite
    }

    // DELETE : supprime la commande (ses ventes partent avec, grâce à ON DELETE CASCADE)
    public function supprimerCommande($idCommande)
    {
        config::getConnexion()->prepare("DELETE FROM commande WHERE idCommande = :id")->execute(['id' => $idCommande]);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
    }

    // Chiffres du tableau de bord
    public function statistiques()
    {
        $db = config::getConnexion();
        return [
            'nbCommandes' => $db->query("SELECT COUNT(*) FROM commande")->fetchColumn(),                                   // total
            'enAttente'   => $db->query("SELECT COUNT(*) FROM commande WHERE statutCommande = 'En attente'")->fetchColumn(), // à traiter
            'chiffre'     => $db->query("SELECT COALESCE(SUM(total),0) FROM commande WHERE statutCommande <> 'Annulée'")->fetchColumn(), // CA
            'panierMoyen' => $db->query("SELECT COALESCE(AVG(total),0) FROM commande WHERE statutCommande <> 'Annulée'")->fetchColumn(), // panier moyen
            'parStatut'   => $db->query("SELECT statutCommande, COUNT(*) nb FROM commande GROUP BY statutCommande")->fetchAll(PDO::FETCH_KEY_PAIR) // [statut => nombre]
        ];
    }
}

?>
