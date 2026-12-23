<?php
// =========================================================
// DashboardBoutiqueController : vue d'ensemble des ventes et des commandes
// =========================================================

require_once __DIR__ . '/../../FrontOffice/boutique/VenteController.php';     // statistiques des ventes
require_once __DIR__ . '/../../FrontOffice/boutique/ECommerceController.php'; // statistiques des commandes

class DashboardBoutiqueController extends ControllerBoutique
{
    protected $page = 'dashboard';                                    // lien actif
    protected $title = 'Tableau de bord · TERRAQ Admin';              // titre de l'onglet

    public function index()
    {
        $venteC = new VenteController();                              // contrôleur des ventes
        $ecommerceC = new ECommerceController();                      // contrôleur des commandes

        $parJour = $venteC->ventesParJour(7);                         // CA des 7 derniers jours
        $parCategorie = $venteC->chiffreParCategorie();               // CA par catégorie

        $this->render('dashboard', [
            'statsCmd'     => $ecommerceC->statistiques(),            // compteurs commandes
            'statsVente'   => $venteC->statistiquesVentes(),          // compteurs ventes
            'parJour'      => $parJour,                               // graphique en colonnes
            'parCategorie' => $parCategorie,                          // barres horizontales
            'top'          => $venteC->meilleuresVentes(5),           // top 5 produits
            'dernieres'    => $ecommerceC->dernieresCommandes(5),     // 5 dernières commandes
            'maxJour'      => max(1, max(array_column($parJour, 'chiffre'))), // colonne la plus haute (jamais 0)
            'maxCat'       => $parCategorie ? max(array_column($parCategorie, 'chiffre')) : 1, // barre la plus longue
        ]);
    }
}

?>
