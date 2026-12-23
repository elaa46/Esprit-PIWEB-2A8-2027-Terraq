<?php

require_once __DIR__ . '/../../../config/utilisateurs.php';  // on charge le fichier config.php
require_once __DIR__ . '/../../../config/Securite.php';  // on charge le fichier Securite.php
require_once __DIR__ . '/UtilisateurController.php';  // on charge le contrôleur UtilisateurController
require_once __DIR__ . '/RoleController.php';  // on charge le contrôleur RoleController
require_once __DIR__ . '/JournalController.php';  // on charge le contrôleur JournalController

// Authentification, sessions et contrôle d'accès
class AuthController
{
    private $utilisateurC;
    private $journalC;

    // Utilisateur connecté (rechargé depuis la base à chaque page)
    private static $courant = null;

    public function __construct()
    {
        $this->utilisateurC = new UtilisateurController();  // on prépare le contrôleur UtilisateurController
        $this->journalC = new JournalController();  // on prépare le contrôleur JournalController
    }

    // =====================================================
    // INSCRIPTION (FrontOffice)
    // =====================================================

    // Retourne [ok, erreurs]. Règles : seuls les rôles AGRICULTEUR et CLIENT peuvent s'inscrire seuls ;
    // un compte AGRICULTEUR doit être validé par un modérateur avant la première connexion.
    public function inscrire($d)
    {
        $roleC = new RoleController();  // nouvel objet RoleController
        $role = in_array($d['typeCompte'] ?? '', ['AGRICULTEUR', 'CLIENT']) ? $roleC->getParCode($d['typeCompte']) : null;

        $statut = ($role && $role['code'] === 'AGRICULTEUR') ? 'en_attente' : 'actif';
        $u = new Utilisateur($role['idRole'] ?? 0, $d['nom'] ?? '', $d['prenom'] ?? '', $d['email'] ?? '',
                             $d['motDePasse'] ?? '', $d['telephone'] ?? '', $d['ville'] ?? '', '', $statut);

        $erreurs = (new UtilisateurController())->validerUtilisateur($u, true);
        if (!$role) {  // rien trouvé ?
            $erreurs['typeCompte'] = "Choisissez le type de compte.";  // message d'erreur du champ « typeCompte »
        }
        if (($d['motDePasse'] ?? '') !== ($d['confirmation'] ?? '')) {
            $erreurs['confirmation'] = "Les deux mots de passe ne sont pas identiques.";  // message d'erreur du champ « confirmation »
        }
        if (empty($erreurs['email']) && $this->utilisateurC->emailExiste($u->getEmail())) {
            $erreurs['email'] = "Un compte existe déjà avec cet e-mail.";  // message d'erreur du champ « email »
        }
        if (empty($d['conditions'])) {
            $erreurs['conditions'] = "Vous devez accepter les conditions d'utilisation.";  // message d'erreur du champ « conditions »
        }
        if ($erreurs) {
            return [false, $erreurs, null];
        }

        $id = $this->utilisateurC->ajouter($u);  // on demande au contrôleur métier : ajouter()
        return [true, [], $statut];
    }

    // =====================================================
    // CONNEXION / DÉCONNEXION
    // =====================================================

    // Retourne [ok, message]. $backOffice = true : seuls les rôles avec accès administration sont acceptés
    public function connecter($email, $motDePasse, $backOffice = false)
    {
        $email = strtolower(trim($email));
        $u = $this->utilisateurC->getPourConnexion($email);  // on demande au contrôleur métier : getPourConnexion()
        $messageGenerique = "E-mail ou mot de passe incorrect.";   // même message : on ne révèle pas si l'e-mail existe

        if (!$u) {  // rien trouvé ?
            $this->journalC->ajouter(null, $email, false, 'E-mail inconnu');
            return [false, $messageGenerique];
        }

        // Règle métier : compte verrouillé 15 min après 5 erreurs (protection contre la force brute)
        if ($u['bloqueJusqua'] && strtotime($u['bloqueJusqua']) > time()) {
            $minutes = ceil((strtotime($u['bloqueJusqua']) - time()) / 60);
            $this->journalC->ajouter($u['idUtilisateur'], $email, false, 'Compte verrouillé');
            return [false, "Trop de tentatives. Réessayez dans $minutes minute(s)."];
        }

        if (!password_verify($motDePasse, $u['motDePasse'])) {  // compare le mot de passe saisi au hachage
            $tentatives = $u['tentativesEchouees'] + 1;
            $bloque = $tentatives >= MAX_TENTATIVES ? date('Y-m-d H:i:s', time() + DUREE_BLOCAGE_MINUTES * 60) : null;
            config::getConnexion()->prepare(
                "UPDATE utilisateur SET tentativesEchouees = :t, bloqueJusqua = :b WHERE idUtilisateur = :id"
            )->execute(['t' => $bloque ? 0 : $tentatives, 'b' => $bloque, 'id' => $u['idUtilisateur']]);  // on exécute la requête avec ses valeurs
            $this->journalC->ajouter($u['idUtilisateur'], $email, false, 'Mot de passe incorrect');

            if ($bloque) {
                return [false, "Trop de tentatives : compte verrouillé pendant " . DUREE_BLOCAGE_MINUTES . " minutes."];
            }
            $restantes = MAX_TENTATIVES - $tentatives;
            return [false, $messageGenerique . ($restantes <= 2 ? " Encore $restantes essai(s) avant le verrouillage." : '')];
        }

        if ($u['statut'] === 'bloque') {
            $this->journalC->ajouter($u['idUtilisateur'], $email, false, 'Compte bloqué');
            return [false, "Votre compte a été bloqué par un modérateur. Contactez contact@terraq.tn."];
        }
        if ($u['statut'] === 'en_attente') {
            $this->journalC->ajouter($u['idUtilisateur'], $email, false, 'Compte en attente');
            return [false, "Votre compte agriculteur est en attente de validation par un modérateur."];
        }
        if ($backOffice && !$u['accesBackOffice']) {
            $this->journalC->ajouter($u['idUtilisateur'], $email, false, 'Accès administration refusé');
            return [false, "Votre rôle ne donne pas accès à l'administration."];
        }

        // Connexion réussie
        if (password_needs_rehash($u['motDePasse'], PASSWORD_DEFAULT)) {
            $this->utilisateurC->modifierMotDePasse($u['idUtilisateur'], $motDePasse);
        }
        config::getConnexion()->prepare(
            "UPDATE utilisateur SET tentativesEchouees = 0, bloqueJusqua = NULL, derniereConnexion = NOW() WHERE idUtilisateur = :id"
        )->execute(['id' => $u['idUtilisateur']]);  // on exécute la requête avec ses valeurs
        $this->journalC->ajouter($u['idUtilisateur'], $email, true, 'Connexion réussie');

        session_regenerate_id(true);   // nouvel identifiant de session : empêche la fixation de session
        $_SESSION['idUtilisateur'] = (int) $u['idUtilisateur'];  // on garde « idUtilisateur » dans la session
        $_SESSION['empreinte'] = Securite::empreinte();  // on garde « empreinte » dans la session
        $_SESSION['derniereActivite'] = time();  // on garde « derniereActivite » dans la session
        $_SESSION['precedenteConnexion'] = $u['derniereConnexion'];  // on garde « precedenteConnexion » dans la session

        return [true, "Bienvenue " . $u['prenom'] . " !"];
    }

    public static function deconnecter($message = "Vous êtes déconnecté.", $type = 'success')
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);  // on fait expirer le cookie
        }
        session_destroy();  // on supprime la session côté serveur
        // nouvelle session vide pour afficher le message
        terraqDemarrerSession();
        session_regenerate_id(true);  // nouvel identifiant de session (anti fixation de session)
        flash($message, $type);  // message affiché une seule fois sur la page suivante
    }

    // =====================================================
    // SESSION : vérifiée au début de chaque page
    // =====================================================
    public static function verifierSession()
    {
        if (empty($_SESSION['idUtilisateur'])) {
            return;
        }
        // 1. Inactivité trop longue
        if (time() - ($_SESSION['derniereActivite'] ?? 0) > SESSION_DUREE_INACTIVITE) {
            self::deconnecter("Session expirée après 30 minutes d'inactivité. Reconnectez-vous.", 'error');
            return;
        }
        // 2. Navigateur différent : la session a peut-être été volée
        if (!hash_equals($_SESSION['empreinte'] ?? '', Securite::empreinte())) {
            self::deconnecter("Session refusée pour des raisons de sécurité.", 'error');
            return;
        }
        // 3. Le compte a été supprimé ou bloqué entre-temps
        $u = (new UtilisateurController())->getUtilisateur($_SESSION['idUtilisateur']);
        if (!$u || $u['statut'] !== 'actif') {
            self::deconnecter("Votre compte n'est plus actif.", 'error');
            return;
        }
        $u['permissions'] = (new RoleController())->codesPermissions($u['idRole']);
        self::$courant = $u;
        $_SESSION['derniereActivite'] = time();  // on garde « derniereActivite » dans la session
    }

    // =====================================================
    // CONTRÔLE D'ACCÈS
    // =====================================================
    public static function utilisateur()
    {
        return self::$courant;
    }

    public static function estConnecte()
    {
        return self::$courant !== null;
    }

    // L'utilisateur connecté a-t-il cette permission ?
    public static function peut($permission)
    {
        return self::$courant !== null && in_array($permission, self::$courant['permissions'], true);
    }

    public static function estAdmin()
    {
        return self::$courant !== null && self::$courant['codeRole'] === 'ADMIN';
    }

    // À appeler en haut d'une page réservée aux membres connectés
    public static function exigerConnexion()
    {
        if (!self::estConnecte()) {
            // on garde le message déjà prévu (ex : "session expirée") s'il y en a un
            if (empty($_SESSION['flash'])) {
                flash("Connectez-vous pour accéder à cette page.", 'error');  // message affiché une seule fois sur la page suivante
            }
            rediriger(FO_URL . 'connexion.php?retour=' . urlencode($_SERVER['REQUEST_URI']));  // redirection vers une autre page
        }
    }

    public static function exigerPermission($permission)
    {
        self::exigerConnexion();  // page protégée : il faut être connecté
        if (!self::peut($permission)) {
            rediriger(FO_URL . '403.php');  // redirection vers une autre page
        }
    }

    // =====================================================
    // MOT DE PASSE OUBLIÉ / CHANGEMENT
    // =====================================================

    // Crée un lien de réinitialisation valable 30 minutes. Retourne le jeton (ou null si e-mail inconnu).
    // Le jeton est stocké haché : même avec la base, personne ne peut l'utiliser.
    public function demanderReinitialisation($email)
    {
        $u = $this->utilisateurC->getPourConnexion($email);  // on demande au contrôleur métier : getPourConnexion()
        if (!$u || $u['statut'] === 'bloque') {
            return null;  // rien à renvoyer
        }
        $jeton = bin2hex(random_bytes(32));  // valeur aléatoire impossible à deviner
        config::getConnexion()->prepare(
            "UPDATE utilisateur SET resetToken = :t, resetExpire = DATE_ADD(NOW(), INTERVAL " . (int) DUREE_LIEN_RESET_MINUTES . " MINUTE)
             WHERE idUtilisateur = :id"
        )->execute(['t' => hash('sha256', $jeton), 'id' => $u['idUtilisateur']]);  // on exécute la requête avec ses valeurs
        return $jeton;
    }

    // Retourne l'utilisateur lié à un jeton valide, sinon null
    public function utilisateurDuJeton($jeton)
    {
        if (!is_string($jeton) || !preg_match('/^[a-f0-9]{64}$/', $jeton)) {  // vérifie le format avec une expression régulière
            return null;  // rien à renvoyer
        }
        $req = config::getConnexion()->prepare(
            "SELECT idUtilisateur, prenom, email FROM utilisateur WHERE resetToken = :t AND resetExpire > NOW()"
        );
        $req->execute(['t' => hash('sha256', $jeton)]);  // on exécute la requête avec ses valeurs
        return $req->fetch() ?: null;  // on récupère une ligne (ou false)
    }

    // Vérifie et enregistre un nouveau mot de passe. Retourne un tableau d'erreurs (vide = succès)
    public function nouveauMotDePasse($idUtilisateur, $mdp, $confirmation)
    {
        $erreurs = [];  // pas d'erreur au départ
        $erreur = UtilisateurController::verifierMotDePasse($mdp);
        if ($erreur) $erreurs['motDePasse'] = $erreur;
        if ($mdp !== $confirmation) $erreurs['confirmation'] = "Les deux mots de passe ne sont pas identiques.";
        if (!$erreurs) {  // rien trouvé ?
            $this->utilisateurC->modifierMotDePasse($idUtilisateur, $mdp);
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }

    // Changement depuis le profil : il faut d'abord donner le mot de passe actuel
    public function changerMotDePasse($idUtilisateur, $actuel, $nouveau, $confirmation)
    {
        $u = $this->utilisateurC->getPourConnexion(self::$courant['email']);  // on demande au contrôleur métier : getPourConnexion()
        if (!password_verify($actuel, $u['motDePasse'])) {  // compare le mot de passe saisi au hachage
            return ['actuel' => "Mot de passe actuel incorrect."];
        }
        if ($actuel === $nouveau) {
            return ['motDePasse' => "Le nouveau mot de passe doit être différent de l'actuel."];
        }
        $erreurs = $this->nouveauMotDePasse($idUtilisateur, $nouveau, $confirmation);
        if (!$erreurs) {  // rien trouvé ?
            session_regenerate_id(true);  // nouvel identifiant de session (anti fixation de session)
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }
}

// La session est vérifiée dès que ce fichier est chargé
AuthController::verifierSession();

?>
