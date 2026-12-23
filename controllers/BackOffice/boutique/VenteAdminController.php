<?php
// =========================================================
// VenteAdminController : CRUD des ventes dans l'administration
// =========================================================

require_once __DIR__ . '/../../FrontOffice/boutique/VenteController.php';   // logique des ventes
require_once __DIR__ . '/../../FrontOffice/boutique/VendeurController.php'; // filtre par ferme

class VenteAdminController extends ControllerBoutique
{
    protected $page = 'ventes';                                       // lien actif
    protected $title = 'Ventes · TERRAQ Admin';                       // titre de l'onglet

    private $venteC;                                                  // contrôleur métier

    public function __construct()
    {
        parent::__construct();                                        // contrôle d'accès admin
        $this->venteC = new VenteController();  // on prépare le contrôleur VenteController
    }

    // ---------- READ : liste avec filtres ----------
    public function index()
    {
        $statut = $_GET['statut'] ?? '';                              // filtre statut
        $idVendeur = $_GET['vendeur'] ?? '';                          // filtre ferme
        $ventes = $this->venteC->toutesLesVentes($statut, $idVendeur);  // on demande au contrôleur métier : toutesLesVentes()
        $total = 0;                                                   // total des ventes valides affichées
        foreach ($ventes as $v) {  // on parcourt chaque élément de $ventes
            if ($v['statutVente'] !== 'Annulée') {
                $total += $v['montant'];
            }
        }
        $vendeurC = new VendeurController();
        $this->render('ventes', [
            'ventes'    => $ventes,
            'total'     => $total,
            'statut'    => $statut,
            'idVendeur' => $idVendeur,
            'vendeurs'  => $vendeurC->tousLesVendeurs(),
            'stats'     => $this->venteC->statistiquesVentes(),
            'statuts'   => VenteController::statuts(),
        ]);
    }

    // ---------- FONCTIONNALITÉ AVANCÉE : export Excel (CSV) des ventes ----------
    public function exporter()
    {
        $ventes = $this->venteC->toutesLesVentes($_GET['statut'] ?? '', $_GET['vendeur'] ?? ''); // les mêmes ventes que la liste (mêmes filtres)

        header('Content-Type: text/csv; charset=UTF-8');                         // on dit au navigateur : c'est un fichier CSV
        header('Content-Disposition: attachment; filename="ventes-' . date('Y-m-d') . '.csv"'); // il le télécharge (ex : ventes-2026-12-03.csv)

        $fichier = fopen('php://output', 'w');                                   // on écrit directement dans la réponse
        fwrite($fichier, "\xEF\xBB\xBF");                                       // BOM : Excel affiche bien les accents
        fputcsv($fichier, ['Commande', 'Client', 'Produit', 'Ferme', 'Quantité', 'Prix unitaire', 'Montant', 'Statut', 'Date'], ';'); // ligne des titres

        foreach ($ventes as $v) {                                                // une ligne par vente
            fputcsv($fichier, [
                $v['reference'], $v['nomClient'], $v['nom'], $v['ferme'],
                $v['quantite'], $v['prixUnitaire'], $v['montant'], $v['statutVente'],
                date('d/m/Y', strtotime($v['dateVente'])),
            ], ';');                                                             // ; = séparateur d'Excel en français
        }
        fclose($fichier);                                                        // on ferme le fichier
        exit;                                                                    // rien d'autre après le fichier
    }

    // ---------- CREATE ----------
    public function ajouter()
    {
        $vente = ['idCommande' => (int) ($_GET['commande'] ?? 0), 'idProduit' => 0, 'quantite' => 1, 'statutVente' => 'En attente']; // valeurs de départ
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            $this->exigerPost('ventes');                              // CSRF
            $vente = $this->lireFormulaire();                         // valeurs saisies
            $produit = $this->venteC->getProduit($vente['idProduit']);
            $stock = 0;                                               // produit inconnu : aucun stock
            if ($produit) {
                $stock = $produit['stock'];
            }
            $erreurs = $this->venteC->validerVente($vente['idCommande'], $vente['idProduit'], $vente['quantite'], $vente['statutVente'], $stock);
            if (!$erreurs && !$this->venteC->commandeOuverte($vente['idCommande'])) { // règle : pas d'ajout dans une commande annulée
                $erreurs['idCommande'] = "Cette commande n'existe pas ou elle est annulée.";  // message d'erreur du champ « idCommande »
            }
            if (!$erreurs) {  // rien trouvé ?
                $this->venteC->ajouterVente($vente['idCommande'], $vente['idProduit'], (int) $vente['quantite'], $vente['statutVente']);
                $this->retour('commande-voir', "Vente ajoutée. Les totaux de la commande sont à jour.", 'success', ['id' => $vente['idCommande']]);  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Nouvelle vente · TERRAQ Admin';  // on remplit l'attribut title
        $this->afficherFormulaire($vente, $erreurs, false);
    }

    // ---------- UPDATE ----------
    public function modifier()
    {
        $id = (int) ($_GET['id'] ?? 0);  // on lit un nombre entier envoyé par l'adresse
        $vente = $this->venteC->getVente($id);                        // vente actuelle
        if (!$vente) {  // rien trouvé ?
            $this->retour('ventes', "Vente introuvable.", 'error');  // retour vers une autre page avec un message
        }
        if ($vente['statutVente'] === 'Annulée') {                    // règle : une vente annulée ne se modifie plus
            $this->retour('ventes', "Une vente annulée ne peut plus être modifiée.", 'error');  // retour vers une autre page avec un message
        }
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            $this->exigerPost('ventes');
            $saisie = $this->lireFormulaire();
            // stock possible = stock restant + ce que cette vente avait déjà pris
            $produit = $this->venteC->getProduit($vente['idProduit']);
            $stock = $produit['stock'] + $vente['quantite'];

            $vente['quantite'] = $saisie['quantite'];                 // seuls la quantité et le statut changent
            $vente['statutVente'] = $saisie['statutVente'];
            $erreurs = $this->venteC->validerVente($vente['idCommande'], $vente['idProduit'], $vente['quantite'], $vente['statutVente'], $stock);  // on demande au contrôleur métier : validerVente()
            if (!$erreurs) {  // rien trouvé ?
                $this->venteC->modifierVente($id, (int) $vente['quantite'], $vente['statutVente']);
                $this->retour('commande-voir', "Vente modifiée.", 'success', ['id' => $vente['idCommande']]);  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Modifier une vente · TERRAQ Admin';  // on remplit l'attribut title
        $this->afficherFormulaire($vente, $erreurs, true);
    }

    // ---------- UPDATE rapide du statut depuis la liste ----------
    public function statut()
    {
        $this->exigerPost('ventes');
        $id = (int) ($_POST['idVente'] ?? 0);
        $ok = $this->venteC->changerStatutVente($id, $_POST['statut'] ?? '');

        $message = "Cette vente ne peut plus être modifiée.";
        $type = 'error';
        if ($ok) {
            $message = "Statut de la vente mis à jour.";
            $type = 'success';
        }
        $this->retour('ventes', $message, $type, $this->filtres());
    }

    // ---------- DELETE ----------
    public function supprimer()
    {
        $this->exigerPost('ventes');
        $id = (int) ($_POST['idVente'] ?? 0);
        $ok = $this->venteC->supprimerVente($id);

        $message = "Vente introuvable.";
        $type = 'error';
        if ($ok) {
            $message = "Vente supprimée.";
            $type = 'success';
        }
        $this->retour('ventes', $message, $type, $this->filtres());
    }

    // ---------- outils privés ----------

    private function lireFormulaire()
    {
        return [
            'idCommande'  => (int) ($_POST['idCommande'] ?? 0),       // commande choisie
            'idProduit'   => (int) ($_POST['idProduit'] ?? 0),        // produit choisi
            'quantite'    => trim($_POST['quantite'] ?? ''),          // quantité (vérifiée ensuite)
            'statutVente' => $_POST['statutVente'] ?? '',             // statut choisi
        ];
    }

    private function filtres()
    {
        $filtres = [];
        if (!empty($_POST['filtreStatut'])) {
            $filtres['statut'] = $_POST['filtreStatut'];
        }
        if (!empty($_POST['filtreVendeur'])) {
            $filtres['vendeur'] = $_POST['filtreVendeur'];
        }
        return $filtres;
    }

    private function afficherFormulaire($vente, $erreurs, $modeEdition)
    {
        $this->render('vente-form', [
            'vente'       => $vente,
            'erreurs'     => $erreurs,
            'modeEdition' => $modeEdition,
            'commandes'   => $this->venteC->commandesModifiables(),   // menu des commandes (jointure)
            'produits'    => $this->venteC->produitsVendables(),      // menu des produits
            'statuts'     => VenteController::statuts(),
        ]);
    }
}

?>
