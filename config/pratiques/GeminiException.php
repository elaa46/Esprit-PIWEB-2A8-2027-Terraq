<?php
/** Erreur de l'API Gemini : un message clair pour l'utilisateur + un détail technique pour le journal PHP */
class GeminiException extends RuntimeException
{
    private string $messageUtilisateur;

    public function __construct(string $messageUtilisateur, string $detail)
    {
        parent::__construct($detail);
        $this->messageUtilisateur = $messageUtilisateur;
    }

    public function getMessageUtilisateur(): string { return $this->messageUtilisateur; }
}
