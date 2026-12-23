<?php
// =========================================================
// ProduitBoutiqueAdminController : modération des offres publiées par les fermes
// =========================================================

require_once __DIR__ . '/../../FrontOffice/boutique/ProduitBoutiqueController.php'; // logique des produits

class ProduitBoutiqueAdminController extends ControllerBoutique
{
    protected $page = 'produits';                                     // lien actif
    protected $title = 'Offres · TERRAQ Admin';                       // titre de l'onglet

    public function index()
    {
        $this->render('produits', ['produits' => (new ProduitBoutiqueController())->tousLesProduits()]); // toutes les offres
    }

    // Publier / retirer une offre
    public function basculer()
    {
        $this->exigerPost('produits');                                // POST + CSRF
        (new ProduitBoutiqueController())->basculerActif((int) ($_POST['idProduit'] ?? 0));
        $this->retour('produits', "Statut de l'offre mis à jour.");  // retour vers une autre page avec un message
    }

    // Supprimer une offre (et ses ventes, par ON DELETE CASCADE)
    public function supprimer()
    {
        $this->exigerPost('produits');
        (new ProduitBoutiqueController())->supprimerProduit((int) ($_POST['idProduit'] ?? 0));
        $this->retour('produits', "Offre supprimée.");  // retour vers une autre page avec un message
    }
}

?>
