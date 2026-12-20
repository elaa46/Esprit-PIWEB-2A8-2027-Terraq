<?php
/** Tableau de bord du Back Office : statistiques et règles métiers avancées */
class DashboardController extends Controller
{
    public function index(): void
    {
        $pratique = new Pratique();
        $expl     = new Exploitation();
        $this->render('back/dashboard', [
            'pageTitle' => 'Tableau de bord', 'active' => 'dashboard',
            'stats'  => $pratique->stats(),
            'scores' => $expl->search(['sort' => 'nom']),
            'categories' => $pratique->parCategorie(),
            'retards'    => $pratique->enRetard(),
        ]);
    }
}
