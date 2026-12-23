<?php

// Tableau de bord : chiffres clés des utilisateurs
class DashboardUtilisateursController extends ControllerUtilisateurs
{
    protected $page = 'dashboard';  // attribut page
    protected $title = 'Tableau de bord · TERRAQ Admin';  // attribut title
    protected $permission = 'dashboard.voir';  // attribut permission

    public function index()
    {
        $utilisateurC = new UtilisateurController();  // nouvel objet UtilisateurController
        $roles = (new RoleController())->lister();

        $this->render('dashboard', [
            'stats'        => $utilisateurC->statistiques(),
            'parJour'      => $utilisateurC->inscriptionsParJour(7),
            'roles'        => $roles,
            'maxRole'      => max(1, max(array_column($roles, 'nbUtilisateurs'))),
            'enAttente'    => $utilisateurC->lister(['statut' => 'en_attente']),
            'journal'      => AuthController::peut('journal.voir') ? (new JournalController())->lister(['limite' => 6]) : [],
            'statsJournal' => (new JournalController())->statistiques(),
        ]);
    }
}

?>
