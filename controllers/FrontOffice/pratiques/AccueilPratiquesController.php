<?php

/** Page de présentation du module Agriculture Durable. */
class AccueilPratiquesController extends ControllerPratiques
{
    public function index(): void
    {
        $this->render('accueil', [
            'pageTitle' => 'Accueil',
            'active' => 'accueil',
        ]);
    }
}
