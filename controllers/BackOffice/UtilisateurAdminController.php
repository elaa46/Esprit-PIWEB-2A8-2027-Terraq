<?php

// Gestion des utilisateurs (CRUD) dans le BackOffice
class UtilisateurAdminController extends ControllerUtilisateurs
{
    protected $page = 'utilisateurs';  // attribut page
    protected $title = 'Utilisateurs · TERRAQ Admin';  // attribut title
    protected $permission = 'utilisateurs.voir';   // voir la liste ; modifier demande 'utilisateurs.gerer'

    private $utilisateurC;
    private $roleC;

    public function __construct()
    {
        parent::__construct();  // on lance d'abord le constructeur du parent (contrôle d'accès)
        $this->utilisateurC = new UtilisateurController();  // on prépare le contrôleur UtilisateurController
        $this->roleC = new RoleController();  // on prépare le contrôleur RoleController
    }

    // ---------- Liste ----------
    public function index()
    {
        $filtres = [
            'q'      => trim($_GET['q'] ?? ''),
            'role'   => (int) ($_GET['role'] ?? 0),
            'statut' => array_key_exists($_GET['statut'] ?? '', UtilisateurController::statuts()) ? $_GET['statut'] : '',
            'tri'    => $_GET['tri'] ?? 'recent',
        ];
        $this->render('utilisateurs', [
            'utilisateurs' => $this->utilisateurC->lister($filtres),
            'roles'        => $this->roleC->lister(),
            'filtres'      => $filtres,
            'stats'        => $this->utilisateurC->statistiques(),
        ]);
    }

    // ---------- Fiche détaillée ----------
    public function voir()
    {
        $u = $this->trouver((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)
        $this->title = $u['prenom'] . ' ' . $u['nom'] . ' · TERRAQ Admin';  // on remplit l'attribut title
        $this->render('utilisateur-voir', [
            'u'          => $u,
            'acces'      => $this->roleC->permissionsDetaillees($u['idRole']),
            'connexions' => AuthController::peut('journal.voir')
                            ? (new JournalController())->lister(['idUtilisateur' => $u['idUtilisateur'], 'limite' => 10]) : [],
        ]);
    }

    // ---------- Ajout ----------
    public function ajouter()
    {
        $this->exigerPermission('utilisateurs.gerer');  // vérifie que le rôle a cette permission
        $d = ['idRole' => 0, 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'ville' => '', 'bio' => '', 'statut' => 'actif'];
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            Securite::exigerCsrf(url('utilisateur-ajouter'));  // contrôle du jeton CSRF
            $d = $this->lireFormulaire();
            $u = new Utilisateur($d['idRole'], $d['nom'], $d['prenom'], $d['email'], $_POST['motDePasse'] ?? '',
                                 $d['telephone'], $d['ville'], $d['bio'], $d['statut']);
            $erreurs = (new UtilisateurController())->validerUtilisateur($u, true) + $this->reglesCommunes($d, 0);

            if (!$erreurs) {  // rien trouvé ?
                $id = $this->utilisateurC->ajouter($u);  // on demande au contrôleur métier : ajouter()
                $this->retour('utilisateur-voir', "Compte de " . $d['prenom'] . " " . $d['nom'] . " créé.", 'success', ['id' => $id]);  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Nouvel utilisateur · TERRAQ Admin';  // on remplit l'attribut title
        $this->render('utilisateur-form', ['d' => $d, 'erreurs' => $erreurs, 'modeEdition' => false, 'roles' => $this->rolesAutorises()]);  // on affiche la vue « utilisateur-form » dans le layout
    }

    // ---------- Modification ----------
    public function modifier()
    {
        $this->exigerPermission('utilisateurs.gerer');  // vérifie que le rôle a cette permission
        $cible = $this->trouver((int) ($_GET['id'] ?? 0));  // valeur lue dans l'adresse (?...=)
        $this->protegerAdmin($cible);

        $d = $cible;
        $erreurs = [];  // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {  // le formulaire a été envoyé
            Securite::exigerCsrf(url('utilisateur-modifier', ['id' => $cible['idUtilisateur']]));  // contrôle du jeton CSRF
            $d = $this->lireFormulaire() + $cible;
            $nouveauMdp = $_POST['motDePasse'] ?? '';  // valeur envoyée par le formulaire

            $u = new Utilisateur($d['idRole'], $d['nom'], $d['prenom'], $d['email'], $nouveauMdp, $d['telephone'],
                                 $d['ville'], $d['bio'], $d['statut'], $cible['idUtilisateur']);
            $erreurs = (new UtilisateurController())->validerUtilisateur($u, $nouveauMdp !== '') + $this->reglesCommunes($d, $cible['idUtilisateur']);

            // Règles sur son propre compte : on ne peut pas changer son rôle ni se bloquer
            if ($this->estMoi($cible)) {
                if ((int) $d['idRole'] !== (int) $cible['idRole']) $erreurs['idRole'] = "Vous ne pouvez pas changer votre propre rôle.";
                if ($d['statut'] !== 'actif') $erreurs['statut'] = "Vous ne pouvez pas désactiver votre propre compte.";
            }
            // Règle : il doit rester au moins un administrateur actif
            if (!$erreurs && $this->retireUnAdmin($cible, $d) && $this->utilisateurC->nombreAdminsActifs($cible['idUtilisateur']) === 0) {
                $erreurs['idRole'] = "C'est le dernier administrateur actif : gardez-le administrateur et actif.";  // message d'erreur du champ « idRole »
            }

            if (!$erreurs) {  // rien trouvé ?
                $this->utilisateurC->modifier($u);
                if ($nouveauMdp !== '') {
                    $this->utilisateurC->modifierMotDePasse($cible['idUtilisateur'], $nouveauMdp);
                }
                $this->retour('utilisateur-voir', "Compte modifié.", 'success', ['id' => $cible['idUtilisateur']]);  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Modifier un utilisateur · TERRAQ Admin';  // on remplit l'attribut title
        $this->render('utilisateur-form', ['d' => $d, 'erreurs' => $erreurs, 'modeEdition' => true, 'roles' => $this->rolesAutorises(), 'cible' => $cible]);  // on affiche la vue « utilisateur-form » dans le layout
    }

    // ---------- Valider / bloquer / débloquer (POST) ----------
    public function statut()
    {
        $this->exigerPermission('utilisateurs.gerer');  // vérifie que le rôle a cette permission
        $this->exigerPost('utilisateurs');
        $cible = $this->trouver((int) ($_POST['id'] ?? 0));  // valeur envoyée par le formulaire
        $this->protegerAdmin($cible);
        $statut = $_POST['statut'] ?? '';  // valeur envoyée par le formulaire

        if (!in_array($statut, ['actif', 'bloque'])) {
            $this->retour('utilisateurs', "Action inconnue.", 'error');  // retour vers une autre page avec un message
        }
        if ($this->estMoi($cible)) {
            $this->retour('utilisateurs', "Vous ne pouvez pas bloquer votre propre compte.", 'error');  // retour vers une autre page avec un message
        }
        if ($statut === 'bloque' && $cible['codeRole'] === 'ADMIN' && $this->utilisateurC->nombreAdminsActifs($cible['idUtilisateur']) === 0) {
            $this->retour('utilisateurs', "Impossible de bloquer le dernier administrateur actif.", 'error');  // retour vers une autre page avec un message
        }

        $this->utilisateurC->changerStatut($cible['idUtilisateur'], $statut);
        $nom = $cible['prenom'] . ' ' . $cible['nom'];
        $messages = [
            'actif'  => $cible['statut'] === 'en_attente' ? "Compte de $nom validé : il peut se connecter." : "Compte de $nom débloqué.",
            'bloque' => "Compte de $nom bloqué : il est déconnecté et ne peut plus se connecter.",
        ];
        // retour sur la fiche ou sur la liste, selon la page d'où vient le clic
        $depuisFiche = ($_POST['retour'] ?? '') === 'voir';  // valeur envoyée par le formulaire
        $this->retour($depuisFiche ? 'utilisateur-voir' : 'utilisateurs', $messages[$statut], 'success',
                      $depuisFiche ? ['id' => $cible['idUtilisateur']] : []);
    }

    // ---------- Suppression (POST) ----------
    public function supprimer()
    {
        $this->exigerPermission('utilisateurs.gerer');  // vérifie que le rôle a cette permission
        $this->exigerPost('utilisateurs');
        $cible = $this->trouver((int) ($_POST['id'] ?? 0));  // valeur envoyée par le formulaire
        $this->protegerAdmin($cible);

        if ($this->estMoi($cible)) {
            $this->retour('utilisateurs', "Vous ne pouvez pas supprimer votre propre compte.", 'error');  // retour vers une autre page avec un message
        }
        if ($cible['codeRole'] === 'ADMIN' && $this->utilisateurC->nombreAdminsActifs($cible['idUtilisateur']) === 0) {
            $this->retour('utilisateurs', "Impossible de supprimer le dernier administrateur actif.", 'error');  // retour vers une autre page avec un message
        }
        $this->utilisateurC->supprimer($cible['idUtilisateur']);
        $this->retour('utilisateurs', "Compte de " . $cible['prenom'] . " " . $cible['nom'] . " supprimé.");  // retour vers une autre page avec un message
    }

    // =====================================================
    // Règles métier internes
    // =====================================================

    private function trouver($id)
    {
        $u = $this->utilisateurC->getUtilisateur($id);  // on demande au contrôleur métier : getUtilisateur()
        if (!$u) {  // rien trouvé ?
            $this->retour('utilisateurs', "Utilisateur introuvable.", 'error');  // retour vers une autre page avec un message
        }
        return $u;
    }

    private function estMoi($cible)
    {
        return (int) $cible['idUtilisateur'] === (int) AuthController::utilisateur()['idUtilisateur'];
    }

    // Un modérateur ne peut pas toucher au compte d'un administrateur
    private function protegerAdmin($cible)
    {
        if ($cible['codeRole'] === 'ADMIN' && !AuthController::estAdmin()) {
            $this->retour('utilisateurs', "Seul un administrateur peut modifier le compte d'un administrateur.", 'error');  // retour vers une autre page avec un message
        }
    }

    // Un modérateur ne peut donner que des rôles du site public (pas d'accès à l'administration)
    private function rolesAutorises()
    {
        $roles = $this->roleC->lister();  // on demande au contrôleur métier : lister()
        if (AuthController::estAdmin()) {
            return $roles;
        }
        return array_values(array_filter($roles, fn($r) => !$r['accesBackOffice']));
    }

    // Vérifications communes à l'ajout et à la modification
    private function reglesCommunes($d, $idExclu)
    {
        $erreurs = [];  // pas d'erreur au départ
        if ($this->utilisateurC->emailExiste($d['email'], $idExclu)) {
            $erreurs['email'] = "Un compte existe déjà avec cet e-mail.";  // message d'erreur du champ « email »
        }
        if (!in_array((int) $d['idRole'], array_map('intval', array_column($this->rolesAutorises(), 'idRole')), true)) {
            $erreurs['idRole'] = "Choisissez un rôle que vous avez le droit d'attribuer.";  // message d'erreur du champ « idRole »
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }

    // La modification enlève-t-elle un administrateur actif ?
    private function retireUnAdmin($cible, $d)
    {
        if ($cible['codeRole'] !== 'ADMIN' || $cible['statut'] !== 'actif') return false;
        $nouveauRole = $this->roleC->getRole((int) $d['idRole']);  // on demande au contrôleur métier : getRole()
        return !$nouveauRole || $nouveauRole['code'] !== 'ADMIN' || $d['statut'] !== 'actif';
    }

    private function lireFormulaire()
    {
        return [
            'idRole'    => (int) ($_POST['idRole'] ?? 0),
            'nom'       => trim($_POST['nom'] ?? ''),
            'prenom'    => trim($_POST['prenom'] ?? ''),
            'email'     => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'ville'     => trim($_POST['ville'] ?? ''),
            'bio'       => trim($_POST['bio'] ?? ''),
            'statut'    => $_POST['statut'] ?? 'actif',
        ];
    }
}

?>
