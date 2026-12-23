<?php
// =========================================================
// Modèle Utilisateur : UNE personne inscrite sur TERRAQ
// Il appartient à UN rôle (clé étrangère idRole -> jointure avec la table role)
// Règle MVC de l'atelier : attributs privés + getters/setters + fromArray()
// (le contrôle de saisie est dans UtilisateurController)
// =========================================================

class Utilisateur
{
    // ---------- ATTRIBUTS ----------
    private $idUtilisateur;                                           // identifiant (clé primaire)
    private $idRole;                                                  // rôle (clé étrangère)
    private $nom;                                                     // nom de famille
    private $prenom;                                                  // prénom
    private $email;                                                   // e-mail (unique)
    private $motDePasse;                                              // mot de passe (en clair seulement le temps du contrôle, puis haché)
    private $telephone;                                               // téléphone tunisien
    private $ville;                                                   // ville
    private $bio;                                                     // petite présentation
    private $statut;                                                  // actif / en_attente / bloque

    // ---------- CONSTRUCTEUR ----------
    public function __construct($idRole = 0, $nom = '', $prenom = '', $email = '', $motDePasse = '', $telephone = '',
                                $ville = '', $bio = '', $statut = 'actif', $idUtilisateur = null)
    {
        $this->idUtilisateur = $idUtilisateur;                        // null pour un nouveau compte
        $this->idRole = $idRole;                                      // rôle
        $this->nom = trim($nom);                                      // trim : on enlève les espaces autour
        $this->prenom = trim($prenom);                                // prénom
        $this->email = strtolower(trim($email));                      // e-mail en minuscules (comparaison plus simple)
        $this->motDePasse = $motDePasse;                              // mot de passe
        $this->telephone = trim($telephone);                          // téléphone
        $this->ville = trim($ville);                                  // ville
        $this->bio = trim($bio);                                      // bio
        $this->statut = $statut;                                      // statut
    }

    // ---------- GETTERS ----------
    public function getIdUtilisateur() { return $this->idUtilisateur; } // identifiant
    public function getIdRole() { return $this->idRole; }             // rôle
    public function getNom() { return $this->nom; }                   // nom
    public function getPrenom() { return $this->prenom; }             // prénom
    public function getEmail() { return $this->email; }               // e-mail
    public function getMotDePasse() { return $this->motDePasse; }     // mot de passe
    public function getTelephone() { return $this->telephone; }       // téléphone
    public function getVille() { return $this->ville; }               // ville
    public function getBio() { return $this->bio; }                   // bio
    public function getStatut() { return $this->statut; }             // statut

    // ---------- SETTERS ----------
    public function setIdUtilisateur($id) { $this->idUtilisateur = $id; } // identifiant
    public function setIdRole($idRole) { $this->idRole = $idRole; }   // rôle
    public function setNom($nom) { $this->nom = trim($nom); }         // nom
    public function setPrenom($prenom) { $this->prenom = trim($prenom); } // prénom
    public function setEmail($email) { $this->email = strtolower(trim($email)); } // e-mail
    public function setMotDePasse($mdp) { $this->motDePasse = $mdp; } // mot de passe
    public function setTelephone($t) { $this->telephone = trim($t); } // téléphone
    public function setVille($v) { $this->ville = trim($v); }         // ville
    public function setBio($b) { $this->bio = trim($b); }             // bio
    public function setStatut($statut) { $this->statut = $statut; }   // statut

    // ---------- Ligne SQL -> objet Utilisateur ----------
    public static function fromArray(array $l)
    {
        $u = new self();                                              // objet vide
        $u->setIdUtilisateur((int) ($l['idUtilisateur'] ?? 0));       // identifiant
        $u->setIdRole((int) ($l['idRole'] ?? 0));                     // rôle
        $u->setNom((string) ($l['nom'] ?? ''));                       // nom
        $u->setPrenom((string) ($l['prenom'] ?? ''));                 // prénom
        $u->setEmail((string) ($l['email'] ?? ''));                   // e-mail
        $u->setMotDePasse((string) ($l['motDePasse'] ?? ''));         // hachage (si la colonne est lue)
        $u->setTelephone((string) ($l['telephone'] ?? ''));           // téléphone
        $u->setVille((string) ($l['ville'] ?? ''));                   // ville
        $u->setBio((string) ($l['bio'] ?? ''));                       // bio
        $u->setStatut((string) ($l['statut'] ?? 'actif'));            // statut
        return $u;                                                    // objet rempli
    }
}

?>
