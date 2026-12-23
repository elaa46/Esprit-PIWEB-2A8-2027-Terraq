<?php

// Journal des connexions (lecture seule)
class JournalAdminController extends ControllerUtilisateurs
{
    protected $page = 'journal';  // attribut page
    protected $title = 'Journal des connexions · TERRAQ Admin';  // attribut title
    protected $permission = 'journal.voir';  // attribut permission

    public function index()
    {
        $journalC = new JournalController();  // nouvel objet JournalController
        $filtres = [
            'q'        => trim($_GET['q'] ?? ''),
            'resultat' => in_array($_GET['resultat'] ?? '', ['succes', 'echec']) ? $_GET['resultat'] : '',
            'limite'   => 200,
        ];
        $this->render('journal', [
            'lignes'  => $journalC->lister($filtres),
            'stats'   => $journalC->statistiques(),
            'filtres' => $filtres,
        ]);
    }
}

?>
