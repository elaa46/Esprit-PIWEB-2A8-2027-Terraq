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
        $venteC = new VenteController();
        $ecommerceC = new ECommerceController();
        $parJour = $venteC->ventesParJour();
        $parCategorie = $venteC->chiffreParCategorie();

        // La plus grande valeur donne la barre la plus haute (100 %) de chaque graphique
        $maxJour = 0;
        foreach ($parJour as $j) {
            if ($j['chiffre'] > $maxJour) {
                $maxJour = $j['chiffre'];
            }
        }
        $maxCat = 0;
        foreach ($parCategorie as $c) {
            if ($c['chiffre'] > $maxCat) {
                $maxCat = $c['chiffre'];
            }
        }

        $this->render('dashboard', [
            'statsCmd' => $ecommerceC->statistiques(),
            'statsVente' => $venteC->statistiquesVentes(),
            'parJour' => $parJour,
            'parCategorie' => $parCategorie,
            'top' => $venteC->meilleuresVentes(5),
            'dernieres' => $ecommerceC->dernieresCommandes(),
            'maxJour' => $maxJour,
            'maxCat' => $maxCat
        ]);
    }
}

?>
