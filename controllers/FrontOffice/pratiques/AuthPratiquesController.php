<?php
/** Connexion / déconnexion : elles sont communes à tout TERRAQ, on y renvoie simplement */
class AuthPratiquesController extends ControllerPratiques
{
    public function login(): void { $this->redirect(terraqUrlConnexion(entry($this->area))); }

    public function logout(): void { $this->redirect(terraqUrl('index.php')); }
}
