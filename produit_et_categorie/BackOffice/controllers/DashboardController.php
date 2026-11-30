<?php

require_once __DIR__ . '/../../FrontOffice/controllers/CategorieController.php';
require_once __DIR__ . '/../../FrontOffice/controllers/ProduitController.php';

// Tableau de bord : chiffres clés sur les produits et les catégories
class DashboardController extends Controller
{
    protected $page = 'dashboard';
    protected $title = 'Tableau de bord · TERRAQ Admin';

    public function index()
    {
        $categorieC = new CategorieController();
        $produitC = new ProduitController();

        $categories = $categorieC->listerCategories('', false);

        $this->render('dashboard', [
            'stats'       => $produitC->statistiques(),
            'categories'  => $categories,
            'maxParCat'   => max(1, max(array_column($categories, 'nbProduits') ?: [0])),
            'stockFaible' => $produitC->stockFaible(10),
            'derniers'    => $produitC->derniersProduits(5, false),
            'nbSaison'    => count($produitC->listerProduits(['saison' => 1, 'visibles' => false])),
        ]);
    }
}

?>
