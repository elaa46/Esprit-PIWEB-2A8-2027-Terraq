<?php
/** Tableau de bord du Back Office : statistiques et règles métiers avancées */
class DashboardPratiquesController extends ControllerPratiques
{
    public function index(): void
    {
        $pratique = new Pratique();
        $expl     = new ExploitationDurable();
        $this->render('dashboard', [
            'pageTitle' => 'Tableau de bord', 'active' => 'dashboard',
            'stats'  => $pratique->stats(),
            'scores' => $expl->search(['sort' => 'nom']),
            'categories' => $pratique->parCategorie(),
            'retards'    => $pratique->enRetard(),
        ]);
    }
}
