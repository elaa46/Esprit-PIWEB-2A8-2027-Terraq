<?php
/**
 * Connexion / déconnexion.
 * Intégration : la connexion et la déconnexion sont communes à tout TERRAQ (module Utilisateurs).
 */
class AuthController extends Controller
{
    public function login(): void
    {
        $this->redirect(terraqUrlConnexion(entry($this->area)));
    }

    public function logout(): void
    {
        $this->redirect(terraqUrl('index.php')); // le bouton Déconnexion poste directement vers assets/deconnexion.php
    }
}
