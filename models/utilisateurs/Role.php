<?php
// =========================================================
// Modèle Role : un groupe d'utilisateurs qui ont les mêmes permissions
// Relation N-N avec permission (table d'association role_permission)
// Règle MVC de l'atelier : attributs privés + getters/setters + fromArray()
// (le contrôle de saisie est dans RoleController)
// =========================================================

class Role
{
    // ---------- ATTRIBUTS ----------
    private $idRole;                                                  // identifiant
    private $code;                                                    // code technique en MAJUSCULES (ex : CLIENT)
    private $nom;                                                     // nom affiché
    private $description;                                             // description
    private $couleur;                                                 // couleur du badge (#RRGGBB)
    private $accesBackOffice;                                         // 1 = peut entrer dans l'administration
    private $permissions;                                             // liste des idPermission cochés

    // ---------- CONSTRUCTEUR ----------
    public function __construct($code = '', $nom = '', $description = '', $couleur = '#2F5D45', $accesBackOffice = 0,
                                $permissions = [], $idRole = null)
    {
        $this->idRole = $idRole;                                      // null pour un nouveau rôle
        $this->code = strtoupper(trim($code));                        // toujours en majuscules
        $this->nom = trim($nom);                                      // nom
        $this->description = trim($description);                      // description
        $this->couleur = $couleur;                                    // couleur
        $this->accesBackOffice = $accesBackOffice ? 1 : 0;            // 0 ou 1
        $this->permissions = array_map('intval', $permissions);       // ids forcés en entiers
    }

    // ---------- GETTERS ----------
    public function getIdRole() { return $this->idRole; }             // identifiant
    public function getCode() { return $this->code; }                 // code
    public function getNom() { return $this->nom; }                   // nom
    public function getDescription() { return $this->description; }   // description
    public function getCouleur() { return $this->couleur; }           // couleur
    public function getAccesBackOffice() { return $this->accesBackOffice; } // accès administration ?
    public function getPermissions() { return $this->permissions; }   // permissions cochées

    // ---------- SETTERS ----------
    public function setIdRole($id) { $this->idRole = $id; }           // identifiant
    public function setCode($code) { $this->code = strtoupper(trim($code)); } // code
    public function setNom($nom) { $this->nom = trim($nom); }         // nom
    public function setDescription($d) { $this->description = trim($d); } // description
    public function setCouleur($c) { $this->couleur = $c; }           // couleur
    public function setAccesBackOffice($a) { $this->accesBackOffice = $a ? 1 : 0; } // accès administration
    public function setPermissions($p) { $this->permissions = array_map('intval', $p); } // permissions

    // ---------- Ligne SQL -> objet Role ----------
    public static function fromArray(array $l)
    {
        $r = new self();                                              // objet vide
        $r->setIdRole((int) ($l['idRole'] ?? 0));                     // identifiant
        $r->setCode((string) ($l['code'] ?? ''));                     // code
        $r->setNom((string) ($l['nom'] ?? ''));                       // nom
        $r->setDescription((string) ($l['description'] ?? ''));       // description
        $r->setCouleur((string) ($l['couleur'] ?? '#2F5D45'));        // couleur
        $r->setAccesBackOffice((int) ($l['accesBackOffice'] ?? 0));   // accès administration
        return $r;                                                    // objet rempli (permissions lues à part)
    }
}

?>
