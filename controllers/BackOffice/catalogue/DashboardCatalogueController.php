<?php
// =========================================================
// DashboardCatalogueController : tableau de bord (chiffres clés du catalogue)
// =========================================================

require_once __DIR__ . '/../../FrontOffice/catalogue/CategorieController.php'; // logique des catégories
require_once __DIR__ . '/../../FrontOffice/catalogue/ProduitController.php';   // logique des produits

class DashboardCatalogueController extends ControllerCatalogue
{
    protected $page = 'dashboard';                                    // lien actif de la sidebar
    protected $title = 'Tableau de bord · TERRAQ Admin';              // titre de l'onglet

    public function index()
    {
        $categorieC = new CategorieController();                      // pour lire les catégories
        $produitC = new ProduitController();                          // pour lire les produits

        $categories = $categorieC->listerCategories('', false);       // toutes les catégories (produits masqués compris)

        $this->render('dashboard', [                                  // on envoie les données à la vue "dashboard"
            'stats'       => $produitC->statistiques(),               // compteurs (total, bio, ruptures...)
            'categories'  => $categories,                             // pour le graphique "produits par catégorie"
            'maxParCat'   => max(1, max(array_column($categories, 'nbProduits') ?: [0])), // barre la plus longue (jamais 0)
            'stockFaible' => $produitC->stockFaible(10),              // produits à réapprovisionner
            'derniers'    => $produitC->derniersProduits(5, false),   // 5 derniers ajouts
            'nbSaison'    => count($produitC->listerProduits(['saison' => 1, 'visibles' => false])), // produits de saison ce mois-ci
        ]);
    }
}

?>
