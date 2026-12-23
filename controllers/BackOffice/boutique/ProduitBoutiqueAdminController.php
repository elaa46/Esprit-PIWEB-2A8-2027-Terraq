<?php
// =========================================================
// ProduitBoutiqueAdminController : modération des offres publiées par les fermes
// =========================================================

require_once __DIR__ . '/../../FrontOffice/boutique/ProduitBoutiqueController.php'; // logique des produits

class ProduitBoutiqueAdminController extends ControllerBoutique
{
    protected $page = 'produits';                                     // lien actif
    protected $title = 'Offres · TERRAQ Admin';
    private $produitC;                                                // contrôleur qui parle à la base

    public function __construct()
    {
        parent::__construct();                                        // vérifie le rôle admin
        $this->produitC = new ProduitBoutiqueController();
    }                       // titre de l'onglet

    public function index()
    {
        $this->render('produits', ['produits' => $this->produitC->tousLesProduits()]); // toutes les offres
    }

    // Publier / retirer une offre
    public function basculer()
    {
        $this->exigerPost('produits');                                // POST + CSRF
        $this->produitC->basculerActif((int) ($_POST['idProduit'] ?? 0));
        $this->retour('produits', "Statut de l'offre mis à jour.");  // retour vers une autre page avec un message
    }

    // Supprimer une offre (et ses ventes, par ON DELETE CASCADE)
    public function supprimer()
    {
        $this->exigerPost('produits');
        $this->produitC->supprimerProduit((int) ($_POST['idProduit'] ?? 0));
        $this->retour('produits', "Offre supprimée.");  // retour vers une autre page avec un message
    }
}

?>
