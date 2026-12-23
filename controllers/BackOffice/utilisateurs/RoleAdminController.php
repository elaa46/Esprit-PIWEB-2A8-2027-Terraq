<?php

// Gestion des rôles et de leurs permissions (CRUD) dans le BackOffice
class RoleAdminController extends ControllerUtilisateurs
{
    protected $page = 'roles';  // attribut page
    protected $title = 'Rôles · TERRAQ Admin';  // attribut title
    protected $permission = 'roles.gerer';  // attribut permission

    private $roleC;

    public function __construct()
    {
        parent::__construct();  // on lance d'abord le constructeur du parent (contrôle d'accès)
        $this->roleC = new RoleController();  // on prépare le contrôleur RoleController
    }

    public function index()
    {
        $roles = $this->roleC->lister();  // on demande au contrôleur métier : lister()
        foreach ($roles as &$r) {  // on parcourt chaque élément de $roles
            $r['codes'] = $this->roleC->codesPermissions($r['idRole']);
        }
        $this->render('roles', ['roles' => $roles, 'permissions' => $this->roleC->toutesLesPermissions()]);  // on affiche la vue « roles » dans le layout
    }

    public function ajouter()
    {
        $d = ['code' => '', 'nom' => '', 'description' => '', 'couleur' => '#15803D', 'accesBackOffice' => 0, 'systeme' => 0, 'permissions' => []];
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            Securite::exigerCsrf(url('role-ajouter'));  // contrôle du jeton CSRF
            $d = $this->lireFormulaire() + $d;
            $r = new Role($d['code'], $d['nom'], $d['description'], $d['couleur'], $d['accesBackOffice'], $d['permissions']);  // nouvel objet Role
            $erreurs = $this->roleC->validerRole($r) + $this->reglesCommunes($r, 0);  // on demande au contrôleur métier : validerRole()
            if (!$erreurs) {  // rien trouvé ?
                $this->roleC->ajouter($r);
                $this->retour('roles', "Rôle « " . $r->getNom() . " » créé.");  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Nouveau rôle · TERRAQ Admin';  // on remplit l'attribut title
        $this->render('role-form', ['d' => $d, 'erreurs' => $erreurs, 'modeEdition' => false, 'permissions' => $this->roleC->toutesLesPermissions()]);  // on affiche la vue « role-form » dans le layout
    }

    public function modifier()
    {
        $role = $this->roleC->getRole((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)
        if (!$role) {  // rien trouvé ?
            $this->retour('roles', "Rôle introuvable.", 'error');  // retour vers une autre page avec un message
        }
        $d = $role;
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            Securite::exigerCsrf(url('role-modifier', ['id' => $role['idRole']]));  // contrôle du jeton CSRF
            $d = $this->lireFormulaire() + $role;

            // Règles : le code d'un rôle de base ne change pas (le programme l'utilise)
            if ($role['systeme']) {
                $d['code'] = $role['code'];
            }
            // L'administrateur garde toujours toutes les permissions et l'accès à l'administration
            if ($role['code'] === 'ADMIN') {
                $d['permissions'] = array_merge(...array_values(array_map(fn($g) => array_column($g, 'idPermission'), $this->roleC->toutesLesPermissions())));
                $d['accesBackOffice'] = 1;
            }

            $r = new Role($d['code'], $d['nom'], $d['description'], $d['couleur'], $d['accesBackOffice'], $d['permissions'], $role['idRole']);  // nouvel objet Role
            $erreurs = $this->roleC->validerRole($r) + $this->reglesCommunes($r, $role['idRole']);  // on demande au contrôleur métier : validerRole()

            if (!$erreurs) {  // rien trouvé ?
                $this->roleC->modifier($r);
                $this->retour('roles', "Rôle « " . $r->getNom() . " » modifié.");  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Modifier un rôle · TERRAQ Admin';  // on remplit l'attribut title
        $this->render('role-form', ['d' => $d, 'erreurs' => $erreurs, 'modeEdition' => true, 'role' => $role, 'permissions' => $this->roleC->toutesLesPermissions()]);  // on affiche la vue « role-form » dans le layout
    }

    public function supprimer()
    {
        $this->exigerPost('roles');
        [$ok, $message] = $this->roleC->supprimer((int) ($_POST['id'] ?? 0));
        $this->retour('roles', $message, $ok ? 'success' : 'error');  // retour vers une autre page avec un message
    }

    // ---------- Règles ----------
    private function reglesCommunes(Role $r, $idExclu)
    {
        $erreurs = [];  // pas d'erreur au départ
        if ($this->roleC->existe('code', $r->getCode(), $idExclu)) $erreurs['code'] = "Ce code est déjà utilisé.";
        if ($this->roleC->existe('nom', $r->getNom(), $idExclu)) $erreurs['nom'] = "Ce nom est déjà utilisé.";

        // Règle : accès à l'administration ⇒ la permission « Voir le tableau de bord » est obligatoire
        $idDashboard = null;
        foreach ($this->roleC->toutesLesPermissions() as $groupe) {  // on parcourt chaque élément de $this->roleC->toutesLesPermissions()
            foreach ($groupe as $p) {  // on parcourt chaque élément de $groupe
                if ($p['code'] === 'dashboard.voir') $idDashboard = (int) $p['idPermission'];
            }
        }
        if ($r->getAccesBackOffice() && !in_array($idDashboard, $r->getPermissions(), true)) {
            $erreurs['permissions'] = "Un rôle avec accès à l'administration doit avoir « Voir le tableau de bord ».";  // message d'erreur du champ « permissions »
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }

    private function lireFormulaire()
    {
        return [
            'code'            => trim($_POST['code'] ?? ''),
            'nom'             => trim($_POST['nom'] ?? ''),
            'description'     => trim($_POST['description'] ?? ''),
            'couleur'         => $_POST['couleur'] ?? '',
            'accesBackOffice' => isset($_POST['accesBackOffice']) ? 1 : 0,
            'permissions'     => array_map('intval', (array) ($_POST['permissions'] ?? [])),
        ];
    }
}

?>
