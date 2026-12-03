<?php
// =========================================================
// CommandeAdminController : CRUD des commandes (entité E-Commerce)
// =========================================================

require_once __DIR__ . '/../../FrontOffice/controllers/ECommerceController.php'; // logique des commandes
require_once __DIR__ . '/../../FrontOffice/controllers/VendeurController.php';   // liste des villes

class CommandeAdminController extends Controller
{
    protected $page = 'commandes';                                    // lien actif
    protected $title = 'Commandes · TERRAQ Admin';                    // titre de l'onglet

    private $ecommerceC;                                              // contrôleur métier

    public function __construct()
    {
        parent::__construct();                                        // contrôle d'accès admin
        $this->ecommerceC = new ECommerceController();  // on prépare le contrôleur ECommerceController
    }

    // ---------- READ : liste ----------
    public function index()
    {
        $statut = $_GET['statut'] ?? '';                              // filtre statut
        $recherche = trim($_GET['q'] ?? '');                          // recherche référence / client
        $this->render('commandes', [
            'commandes' => $this->ecommerceC->toutesLesCommandes($statut, $recherche),
            'stats'     => $this->ecommerceC->statistiques(),
            'statut'    => $statut,
            'recherche' => $recherche,
            'statuts'   => ECommerceController::statuts(),
        ]);
    }

    // ---------- READ : détail d'une commande et de ses ventes (jointure) ----------
    public function voir()
    {
        $commande = $this->ecommerceC->getCommandeParId((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)
        if (!$commande) {  // rien trouvé ?
            $this->retour('commandes', "Commande introuvable.", 'error');  // retour vers une autre page avec un message
        }
        $this->title = 'Commande ' . $commande['reference'] . ' · TERRAQ Admin';  // on remplit l'attribut title
        $this->render('commande-voir', [
            'commande' => $commande,
            'lignes'   => $this->ecommerceC->lignesCommande($commande['idCommande']), // ventes de la commande
            'statuts'  => ECommerceController::statuts(),
        ]);
    }

    // ---------- FONCTIONNALITÉ AVANCÉE : facture PDF ----------
    public function facture()
    {
        $commande = $this->ecommerceC->getCommandeParId((int) ($_GET['id'] ?? 0)); // commande demandée
        if (!$commande) {
            $this->retour('commandes', "Commande introuvable.", 'error');
        }
        require_once __DIR__ . '/../../FrontOffice/controllers/FactureController.php';
        (new FactureController())->envoyer($commande, isset($_GET['dl'])); // l'admin peut voir toutes les factures
    }

    // ---------- CREATE ----------
    public function ajouter()
    {
        $commande = ['nomClient' => '', 'emailClient' => '', 'telephoneClient' => '', 'adresseLivraison' => '',
                     'ville' => '', 'modePaiement' => 'Paiement à la livraison', 'statutCommande' => 'En attente'];
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            $this->exigerPost('commandes');                           // CSRF
            $commande = $this->lireFormulaire();
            $erreurs = $this->valider($commande);                     // contrôle PHP
            if (!$erreurs) {  // rien trouvé ?
                $id = $this->ecommerceC->ajouterCommande($this->objet($commande)); // INSERT
                $this->retour('vente-ajouter', "Commande créée. Ajoutez maintenant ses produits.", 'success', ['commande' => $id]);  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Nouvelle commande · TERRAQ Admin';  // on remplit l'attribut title
        $this->afficherFormulaire($commande, $erreurs, false);
    }

    // ---------- UPDATE ----------
    public function modifier()
    {
        $id = (int) ($_GET['id'] ?? 0);  // on lit un nombre entier envoyé par l'adresse
        $commande = $this->ecommerceC->getCommandeParId($id);  // on demande au contrôleur métier : getCommandeParId()
        if (!$commande) {  // rien trouvé ?
            $this->retour('commandes', "Commande introuvable.", 'error');  // retour vers une autre page avec un message
        }
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            $this->exigerPost('commandes');
            $saisie = $this->lireFormulaire();
            $saisie['statutCommande'] = $commande['statutCommande'];  // le statut a son propre bouton (règles de stock)
            $commande = array_merge($commande, $saisie);
            $erreurs = $this->valider($commande);
            if (!$erreurs) {  // rien trouvé ?
                $objet = $this->objet($commande);
                $objet->setIdCommande($id);                           // quelle commande modifier
                $this->ecommerceC->modifierCommande($objet);          // UPDATE
                $this->retour('commande-voir', "Commande modifiée.", 'success', ['id' => $id]);  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Modifier la commande · TERRAQ Admin';  // on remplit l'attribut title
        $this->afficherFormulaire($commande, $erreurs, true);
    }

    // ---------- UPDATE du statut ----------
    public function statut()
    {
        $this->exigerPost('commandes');
        $id = (int) ($_POST['idCommande'] ?? 0);  // on lit un nombre entier envoyé par le formulaire
        $ok = $this->ecommerceC->changerStatut($id, $_POST['statut'] ?? ''); // ventes + stock mis à jour
        $retour = ($_POST['depuis'] ?? '') === 'detail' ? ['commande-voir', ['id' => $id]] : ['commandes', []]; // on revient d'où on vient
        $this->retour($retour[0], $ok ? "Statut de la commande mis à jour." : "Cette commande ne peut plus changer de statut.", $ok ? 'success' : 'error', $retour[1]);  // retour vers une autre page avec un message
    }

    // ---------- DELETE ----------
    public function supprimer()
    {
        $this->exigerPost('commandes');
        $this->ecommerceC->supprimerCommande((int) ($_POST['idCommande'] ?? 0)); // ON DELETE CASCADE supprime ses ventes
        $this->retour('commandes', "Commande supprimée avec ses ventes.");  // retour vers une autre page avec un message
    }

    // ---------- outils privés ----------

    private function lireFormulaire()
    {
        $d = [];  // tableau vide au départ
        foreach (['nomClient', 'emailClient', 'telephoneClient', 'adresseLivraison', 'ville', 'modePaiement', 'statutCommande'] as $champ) {
            $d[$champ] = trim($_POST[$champ] ?? '');                  // chaque champ, sans espaces autour
        }
        return $d;
    }

    private function valider($d)
    {
        $erreurs = $this->ecommerceC->validerFormulaire($d);          // mêmes règles que le formulaire du site
        if (!in_array($d['ville'], VendeurController::villes(), true)) { // ville dans la liste
            $erreurs['ville'] = "Choisissez une ville de la liste.";  // message d'erreur du champ « ville »
        }
        if (!in_array($d['statutCommande'], ECommerceController::statuts(), true)) { // statut valide
            $erreurs['statutCommande'] = "Statut invalide.";  // message d'erreur du champ « statutCommande »
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }

    private function objet($d)
    {
        return new ECommerce($d['nomClient'], $d['emailClient'], $d['telephoneClient'], $d['adresseLivraison'],
                             $d['ville'], $d['modePaiement'], 0, 0, $d['statutCommande']); // objet du modèle
    }

    private function afficherFormulaire($commande, $erreurs, $modeEdition)
    {
        $this->render('commande-form', [
            'commande'    => $commande,
            'erreurs'     => $erreurs,
            'modeEdition' => $modeEdition,
            'villes'      => VendeurController::villes(),
            'modes'       => ECommerceController::modesPaiement(),
            'statuts'     => ECommerceController::statuts(),
        ]);
    }
}

?>
