<?php
// =========================================================
// AuthCatalogueController : inscription, connexion, déconnexion, rôles et CSRF
// Construit en suivant l'atelier "Sessions et Sécurité" (Parties 3 à 7)
// =========================================================

require_once __DIR__ . '/../../../config/catalogue.php';                           // connexion PDO + session sécurisée
require_once __DIR__ . '/../../../models/catalogue/CompteCatalogue.php';                    // le modèle d'un compte

class AuthCatalogueController
{
    private PDO $db;                                                  // la connexion à la base

    public function __construct()
    {
        $this->db = config::getConnexion();                           // on récupère la connexion unique (Singleton)
    }

    // ==============================================================
    // ÉTAT DE LA SESSION
    // ==============================================================

    // true si quelqu'un est connecté (son id est dans la session)
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);                          // la session contient-elle un user_id ?
    }

    // true si l'utilisateur connecté a ce rôle
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role; // connecté ET bon rôle
    }

    // Arrête la page et renvoie vers la connexion si personne n'est connecté
    public static function requireAuth(string $pageConnexion): void
    {
        if (!self::isAuthenticated()) {                               // pas connecté ?
            flash("Connectez-vous pour accéder à cette page.", 'error'); // message pour expliquer
            rediriger($pageConnexion);                                // on part vers la page de connexion
        }
    }

    // Vérifie le rôle à CHAQUE page sensible (pas seulement à la connexion)
    public static function requireRole(string $role, string $pageConnexion): void
    {
        self::requireAuth($pageConnexion);                            // d'abord : être connecté
        if (($_SESSION['role'] ?? null) !== $role) {                  // ensuite : avoir le bon rôle
            http_response_code(403);                                  // code HTTP 403 = accès interdit
            require __DIR__ . '/../../../views/FrontOffice/catalogue/403.php';                    // on affiche la page "accès refusé"
            exit;                                                     // et on arrête tout
        }
    }

    // ==============================================================
    // ACCÈS AUX DONNÉES (requêtes préparées = protection injection SQL)
    // ==============================================================

    // Un compte utilise-t-il déjà cet e-mail ou ce nom ?
    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1'); // requête préparée
        $stmt->execute(['email' => $email, 'username' => $username]); // les valeurs sont envoyées à part, jamais collées au SQL
        return (bool) $stmt->fetch();                                 // une ligne trouvée = déjà pris
    }

    // Ajoute un compte dans la table users
    private function insertUser(CompteCatalogue $user): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)'
        );                                                            // les :noms sont remplacés de façon sûre
        return $stmt->execute([
            'username' => $user->getUsername(),                       // nom d'utilisateur
            'email'    => $user->getEmail(),                          // e-mail
            'password' => $user->getPassword(),                       // mot de passe déjà haché
            'role'     => $user->getRole(),                           // rôle
        ]);
    }

    // Cherche un compte par son e-mail (null si absent)
    private function findByEmail(string $email): ?CompteCatalogue
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1'); // une seule ligne suffit
        $stmt->execute(['email' => $email]);                          // on envoie l'e-mail
        $row = $stmt->fetch();                                        // on lit la ligne
        return $row ? CompteCatalogue::fromArray($row) : null;              // ligne -> objet, ou null
    }

    // Cherche un compte par son identifiant (null si absent)
    public function findById(int $id): ?CompteCatalogue
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1'); // requête préparée
        $stmt->execute(['id' => $id]);                                // on envoie l'id
        $row = $stmt->fetch();                                        // on lit la ligne
        return $row ? CompteCatalogue::fromArray($row) : null;              // ligne -> objet, ou null
    }

    // ==============================================================
    // INSCRIPTION
    // ==============================================================
    public function register(array $post): array
    {
        $errors = [];                                                 // liste des erreurs (vide = tout va bien)

        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {    // le formulaire vient-il bien de notre site ?
            $errors['global'] = "Jeton de sécurité invalide. Réessayez."; // non : on refuse
            return $errors;                                           // inutile d'aller plus loin
        }

        $username        = trim($post['username'] ?? '');             // trim enlève les espaces au début et à la fin
        $email           = trim($post['email'] ?? '');                // e-mail saisi
        $password        = $post['password'] ?? '';                   // mot de passe saisi (on ne le "trim" pas)
        $passwordConfirm = $post['password_confirm'] ?? '';           // confirmation

        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {     // lettres, chiffres, _ ou -, 3 à 50 caractères
            $errors['username'] = "3 à 50 caractères : lettres, chiffres, _ ou -.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {             // format d'e-mail valide ?
            $errors['email'] = "Adresse e-mail invalide.";
        }
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) { // mot de passe fort
            $errors['password'] = "8 caractères minimum, avec au moins une majuscule et un chiffre.";
        }
        if ($password !== $passwordConfirm) {                         // les deux saisies sont-elles identiques ?
            $errors['password_confirm'] = "Les deux mots de passe ne sont pas identiques.";
        }
        if (!empty($errors)) {                                        // s'il y a déjà des erreurs...
            return $errors;                                           // ...on les renvoie au formulaire
        }

        if ($this->existsByEmailOrUsername($email, $username)) {      // règle métier : e-mail et nom uniques
            $errors['email'] = "Cet e-mail ou ce nom d'utilisateur est déjà utilisé.";
            return $errors;
        }

        $user = new CompteCatalogue();                                      // on prépare le nouveau compte
        $user->setUsername($username);                                // nom
        $user->setEmail($email);                                      // e-mail
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT)); // hachage bcrypt (avec sel automatique)
        $user->setRole('user');                                       // rôle FORCÉ à user : personne ne s'inscrit admin

        if (!$this->insertUser($user)) {                              // enregistrement en base
            $errors['global'] = "Une erreur est survenue pendant la création du compte.";
        }
        return $errors;                                               // tableau vide = inscription réussie
    }

    // ==============================================================
    // CONNEXION
    // ==============================================================
    public function login(array $post): array
    {
        $errors = [];                                                 // liste des erreurs

        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {    // contrôle CSRF en premier
            $errors[] = "Jeton de sécurité invalide. Réessayez.";
            return $errors;
        }

        $email    = trim($post['email'] ?? '');                       // e-mail saisi
        $password = $post['password'] ?? '';                          // mot de passe saisi

        if ($email === '' || $password === '') {                      // champs vides ?
            $errors[] = "Entrez votre e-mail et votre mot de passe.";
            return $errors;
        }

        $user = $this->findByEmail($email);                           // on cherche le compte

        // message volontairement vague : on ne dit jamais si c'est l'e-mail ou le mot de passe qui est faux
        if (!$user || !password_verify($password, $user->getPassword())) { // password_verify compare au hachage
            $errors[] = "E-mail ou mot de passe incorrect.";
            return $errors;
        }

        session_regenerate_id(true);                                  // nouvel identifiant de session (anti fixation de session)
        $_SESSION['user_id']       = $user->getId();                  // on garde l'id du compte
        $_SESSION['username']      = $user->getUsername();            // son nom (pour l'affichage)
        $_SESSION['role']          = $user->getRole();                // son rôle (lu en base, jamais choisi par le visiteur)
        $_SESSION['last_activity'] = time();                          // départ du compteur d'inactivité

        return [];                                                    // tableau vide = connexion réussie
    }

    // ==============================================================
    // DÉCONNEXION
    // ==============================================================
    public function logout(): void
    {
        $_SESSION = [];                                               // on vide toutes les données de session
        if (ini_get('session.use_cookies')) {                         // si la session utilise un cookie...
            $params = session_get_cookie_params();                    // ...on récupère ses réglages
            setcookie(session_name(), '', time() - 42000,             // et on le fait expirer dans le passé
                $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();                                            // on supprime le fichier de session sur le serveur
    }

    // ==============================================================
    // CSRF : un jeton secret par session, vérifié à chaque formulaire POST
    // ==============================================================

    // Renvoie le jeton (le crée s'il n'existe pas encore)
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {                         // pas encore de jeton ?
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));      // 64 caractères aléatoires impossibles à deviner
        }
        return $_SESSION['csrf_token'];                               // on renvoie le jeton
    }

    // Compare le jeton reçu avec celui de la session
    public static function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {              // jeton absent d'un côté ou de l'autre
            return false;                                             // refus
        }
        return hash_equals($_SESSION['csrf_token'], $token);          // comparaison sûre (même durée quel que soit le résultat)
    }

    // Petit raccourci pour les vues : le champ caché à mettre dans chaque <form method="post">
    public static function champCsrf(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::getCsrfToken()) . '">'; // champ invisible
    }
}

?>
