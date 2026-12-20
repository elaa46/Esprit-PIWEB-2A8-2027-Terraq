<?php
// =========================================================
// AdministrationController (BackOffice) : l'administrateur choisit l'agriculteur dont il gère le registre
// Les comptes AGRICULTEUR viennent du module Utilisateurs.
// =========================================================
require_once __DIR__ . '/../../FrontOffice/controllers/RegistreController.php';

class AdministrationController
{
    private $agriculteurs;

    public function __construct()
    {
        terraqExigerRole(ROLES_ADMIN);   // rôle ADMIN obligatoire, sinon page 403
        $this->agriculteurs = RegistreController::agriculteurs();
    }

    /** Données de la page « Agriculteurs » */
    public function liste()
    {
        return ['titre' => 'Administration', 'agriculteurs' => $this->agriculteurs];
    }

    /** L'agriculteur choisi (?owner=...), ou null si aucun ne correspond */
    public function agriculteurChoisi()
    {
        foreach ($this->agriculteurs as $a) {
            if ((int) $a['id'] === (int) ($_GET['owner'] ?? 0)) {
                return $a;
            }
        }
        return null;
    }
}
