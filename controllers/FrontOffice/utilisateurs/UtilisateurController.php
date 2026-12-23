<?php

require_once __DIR__ . '/../../../config/utilisateurs.php';  // on charge le fichier config.php
require_once __DIR__ . '/../../../models/utilisateurs/Utilisateur.php';  // on charge le fichier Utilisateur.php

// Toutes les requêtes SQL sur la table utilisateur (CRUD + statistiques)
class UtilisateurController
{
    // ================= LISTES FIXES ET CONTRÔLE DE SAISIE =================
    // (déplacés ici depuis le modèle : le modèle ne garde que ses attributs)

    // Statuts possibles d'un compte : code en base => libellé affiché
    public static function statuts()
    {
        return ['actif' => 'Actif', 'en_attente' => 'En attente', 'bloque' => 'Bloqué'];
    }

    // Villes proposées dans les formulaires
    public static function villes()
    {
        return ['Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Bizerte', 'Béja', 'Jendouba', 'Le Kef', 'Siliana',
                'Sousse', 'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid', 'Gabès', 'Médenine',
                'Tataouine', 'Tozeur', 'Gafsa', 'Kébili', 'Zaghouan'];
    }

    // Règle métier : mot de passe fort. Renvoie un message d'erreur, ou null si le mot de passe est bon
    public static function verifierMotDePasse($mdp)
    {
        if (strlen($mdp) < 8) return "Au moins 8 caractères.";                         // longueur minimale
        if (!preg_match('/[A-Z]/', $mdp)) return "Ajoutez au moins une majuscule.";   // une majuscule
        if (!preg_match('/[a-z]/', $mdp)) return "Ajoutez au moins une minuscule.";   // une minuscule
        if (!preg_match('/[0-9]/', $mdp)) return "Ajoutez au moins un chiffre.";      // un chiffre
        return null;                                                                    // tout est bon
    }

    // Contrôle de saisie d'un utilisateur. $avecMotDePasse = false quand on modifie un profil existant
    public function validerUtilisateur(Utilisateur $u, $avecMotDePasse = true)
    {
        $erreurs = [];                                                                  // pas d'erreur au départ
        $lettres = "/^[\p{L}][\p{L} '\-]{1,49}$/u";                                     // lettres (même accentuées), espace, ' et -

        if (!preg_match($lettres, $u->getNom())) {                                      // nom
            $erreurs['nom'] = "Nom invalide (lettres uniquement, 2 caractères minimum).";  // message d'erreur du champ « nom »
        }
        if (!preg_match($lettres, $u->getPrenom())) {                                   // prénom
            $erreurs['prenom'] = "Prénom invalide (lettres uniquement, 2 caractères minimum).";  // message d'erreur du champ « prenom »
        }
        if (!filter_var($u->getEmail(), FILTER_VALIDATE_EMAIL) || strlen($u->getEmail()) > 120) { // e-mail
            $erreurs['email'] = "Adresse e-mail invalide.";  // message d'erreur du champ « email »
        }
        if ($u->getTelephone() !== '' && !preg_match('/^[2-9][0-9]{7}$/', str_replace(' ', '', $u->getTelephone()))) { // téléphone tunisien
            $erreurs['telephone'] = "Numéro tunisien à 8 chiffres (ex : 22 123 456).";  // message d'erreur du champ « telephone »
        }
        if ($u->getVille() !== '' && !in_array($u->getVille(), self::villes(), true)) { // ville dans la liste
            $erreurs['ville'] = "Choisissez une ville de la liste.";  // message d'erreur du champ « ville »
        }
        if (mb_strlen($u->getBio()) > 255) {                                            // bio courte
            $erreurs['bio'] = "255 caractères maximum.";  // message d'erreur du champ « bio »
        }
        if (!array_key_exists($u->getStatut(), self::statuts())) {                      // statut connu
            $erreurs['statut'] = "Statut invalide.";  // message d'erreur du champ « statut »
        }
        if ($avecMotDePasse) {                                                          // création ou changement de mot de passe
            $erreurMdp = self::verifierMotDePasse($u->getMotDePasse());
            if ($erreurMdp) $erreurs['motDePasse'] = $erreurMdp;
        }
        return $erreurs;                                                                // tableau des erreurs
    }
    // Colonnes lues avec la jointure sur role (on ne renvoie jamais le mot de passe)
    private const COLONNES = "u.idUtilisateur, u.idRole, u.nom, u.prenom, u.email, u.telephone, u.ville, u.bio, u.avatar,
                              u.statut, u.tentativesEchouees, u.bloqueJusqua, u.derniereConnexion, u.dateInscription,
                              r.code AS codeRole, r.nom AS nomRole, r.couleur AS couleurRole, r.accesBackOffice";

    // Liste avec filtres : q (recherche), role, statut, tri
    public function lister($filtres = [])
    {
        $sql = "SELECT " . self::COLONNES . " FROM utilisateur u JOIN role r ON r.idRole = u.idRole WHERE 1 = 1";
        $params = [];  // tableau vide au départ

        if (!empty($filtres['q'])) {
            $sql .= " AND (u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3 OR u.ville LIKE :q4)";
            $motif = '%' . $filtres['q'] . '%';
            $params += ['q1' => $motif, 'q2' => $motif, 'q3' => $motif, 'q4' => $motif];
        }
        if (!empty($filtres['role'])) {
            $sql .= " AND u.idRole = :role";
            $params['role'] = (int) $filtres['role'];
        }
        if (!empty($filtres['statut'])) {
            $sql .= " AND u.statut = :statut";
            $params['statut'] = $filtres['statut'];
        }

        switch ($filtres['tri'] ?? 'recent') {  // choix selon la valeur
            case 'nom':       $sql .= " ORDER BY u.nom, u.prenom"; break;  // cas « nom »
            case 'connexion': $sql .= " ORDER BY u.derniereConnexion IS NULL, u.derniereConnexion DESC"; break;  // cas « connexion »
            default:          $sql .= " ORDER BY u.dateInscription DESC";  // tous les autres cas
        }

        $req = config::getConnexion()->prepare($sql);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute($params);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    public function getUtilisateur($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT " . self::COLONNES . " FROM utilisateur u JOIN role r ON r.idRole = u.idRole WHERE u.idUtilisateur = :id"
        );
        $req->execute(['id' => $id]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    // Pour la connexion : on a besoin du mot de passe haché
    public function getPourConnexion($email)
    {
        $req = config::getConnexion()->prepare(
            "SELECT u.*, r.code AS codeRole, r.accesBackOffice FROM utilisateur u JOIN role r ON r.idRole = u.idRole
             WHERE u.email = :email"
        );
        $req->execute(['email' => strtolower(trim($email))]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    public function emailExiste($email, $idExclu = 0)
    {
        $req = config::getConnexion()->prepare("SELECT COUNT(*) FROM utilisateur WHERE email = :email AND idUtilisateur <> :id");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['email' => strtolower(trim($email)), 'id' => $idExclu]);  // on exécute la requête avec ses valeurs
        return $req->fetchColumn() > 0;  // on récupère une seule valeur
    }

    public function ajouter(Utilisateur $u)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO utilisateur (idRole, nom, prenom, email, motDePasse, telephone, ville, bio, statut)
             VALUES (:role, :nom, :prenom, :email, :mdp, :tel, :ville, :bio, :statut)"
        );
        $req->execute([
            'role' => $u->getIdRole(), 'nom' => $u->getNom(), 'prenom' => $u->getPrenom(), 'email' => $u->getEmail(),
            'mdp' => password_hash($u->getMotDePasse(), PASSWORD_DEFAULT),   // on ne stocke jamais le mot de passe en clair
            'tel' => $u->getTelephone() ?: null, 'ville' => $u->getVille() ?: null, 'bio' => $u->getBio() ?: null,
            'statut' => $u->getStatut()
        ]);
        return (int) config::getConnexion()->lastInsertId();  // identifiant de la ligne qu'on vient d'ajouter
    }

    // Modifie les informations (sans le mot de passe)
    public function modifier(Utilisateur $u)
    {
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur SET idRole = :role, nom = :nom, prenom = :prenom, email = :email, telephone = :tel,
             ville = :ville, bio = :bio, statut = :statut WHERE idUtilisateur = :id"
        );
        $req->execute([
            'role' => $u->getIdRole(), 'nom' => $u->getNom(), 'prenom' => $u->getPrenom(), 'email' => $u->getEmail(),
            'tel' => $u->getTelephone() ?: null, 'ville' => $u->getVille() ?: null, 'bio' => $u->getBio() ?: null,
            'statut' => $u->getStatut(), 'id' => $u->getIdUtilisateur()
        ]);
    }

    public function modifierMotDePasse($id, $nouveau)
    {
        config::getConnexion()->prepare(
            "UPDATE utilisateur SET motDePasse = :mdp, resetToken = NULL, resetExpire = NULL,
             tentativesEchouees = 0, bloqueJusqua = NULL WHERE idUtilisateur = :id"
        )->execute(['mdp' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $id]);  // on exécute la requête avec ses valeurs
    }

    public function modifierAvatar($id, $fichier)
    {
        config::getConnexion()->prepare("UPDATE utilisateur SET avatar = :a WHERE idUtilisateur = :id")
            ->execute(['a' => $fichier, 'id' => $id]);  // on exécute la requête avec ses valeurs
    }

    public function changerStatut($id, $statut)
    {
        // débloquer remet aussi le compteur d'erreurs à zéro
        config::getConnexion()->prepare(
            "UPDATE utilisateur SET statut = :s, tentativesEchouees = 0, bloqueJusqua = NULL WHERE idUtilisateur = :id"
        )->execute(['s' => $statut, 'id' => $id]);  // on exécute la requête avec ses valeurs
    }

    public function supprimer($id)
    {
        $u = $this->getUtilisateur($id);
        config::getConnexion()->prepare("DELETE FROM utilisateur WHERE idUtilisateur = :id")->execute(['id' => $id]);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        if ($u && $u['avatar'] && is_file(AVATAR_DIR . $u['avatar'])) {
            unlink(AVATAR_DIR . $u['avatar']);
        }
    }

    // Règle métier : il doit toujours rester au moins un administrateur actif
    public function nombreAdminsActifs($idExclu = 0)
    {
        $req = config::getConnexion()->prepare(
            "SELECT COUNT(*) FROM utilisateur u JOIN role r ON r.idRole = u.idRole
             WHERE r.code = 'ADMIN' AND u.statut = 'actif' AND u.idUtilisateur <> :id"
        );
        $req->execute(['id' => $idExclu]);  // on exécute la requête avec ses valeurs
        return (int) $req->fetchColumn();  // on récupère une seule valeur
    }

    // Enregistre une photo de profil (jpg, png, webp - 1 Mo max). Retourne [nomFichier, erreur]
    public function uploadAvatar($fichier)
    {
        if (empty($fichier['name'])) return [null, null];
        if ($fichier['error'] !== UPLOAD_ERR_OK) return [null, "Erreur pendant l'envoi de la photo."];

        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = mime_content_type($fichier['tmp_name']);   // on lit le vrai type du fichier, pas son extension
        if (!isset($types[$mime])) return [null, "Format accepté : JPG, PNG ou WEBP."];
        if ($fichier['size'] > 1024 * 1024) return [null, "La photo ne doit pas dépasser 1 Mo."];

        $nom = 'avatar-' . bin2hex(random_bytes(8)) . '.' . $types[$mime];   // nom aléatoire
        move_uploaded_file($fichier['tmp_name'], AVATAR_DIR . $nom);  // on range le fichier envoyé dans le dossier
        return [$nom, null];
    }

    // Pourcentage de profil complété (photo, téléphone, ville, bio)
    public static function completionProfil($u)
    {
        $champs = ['avatar', 'telephone', 'ville', 'bio'];
        $remplis = 2;   // nom/prénom et e-mail sont toujours remplis
        foreach ($champs as $c) {  // on parcourt chaque élément de $champs
            if (!empty($u[$c])) $remplis++;
        }
        return (int) round($remplis / (count($champs) + 2) * 100);
    }

    // ---------- Statistiques (tableau de bord) ----------

    public function statistiques()
    {
        $db = config::getConnexion();
        $parStatut = $db->query("SELECT statut, COUNT(*) FROM utilisateur GROUP BY statut")->fetchAll(PDO::FETCH_KEY_PAIR);  // résultat sous forme [clé => valeur]
        return [
            'total'      => array_sum($parStatut),
            'actif'      => (int) ($parStatut['actif'] ?? 0),
            'en_attente' => (int) ($parStatut['en_attente'] ?? 0),
            'bloque'     => (int) ($parStatut['bloque'] ?? 0),
            'nouveaux7j' => (int) $db->query("SELECT COUNT(*) FROM utilisateur WHERE dateInscription >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn(),
            'connectes24h' => (int) $db->query("SELECT COUNT(*) FROM utilisateur WHERE derniereConnexion >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetchColumn(),
        ];
    }

    // Nombre d'inscriptions pour chacun des N derniers jours
    public function inscriptionsParJour($jours = 7)
    {
        $req = config::getConnexion()->prepare(
            "SELECT DATE(dateInscription) AS jour, COUNT(*) AS nb FROM utilisateur
             WHERE dateInscription >= DATE_SUB(CURDATE(), INTERVAL :j DAY) GROUP BY DATE(dateInscription)"
        );
        $req->bindValue('j', $jours - 1, PDO::PARAM_INT);
        $req->execute();  // on exécute la requête avec ses valeurs
        $parJour = $req->fetchAll(PDO::FETCH_KEY_PAIR);  // résultat sous forme [clé => valeur]

        $resultat = [];  // tableau vide au départ
        for ($i = $jours - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i day"));
            $resultat[] = ['jour' => $date, 'nb' => (int) ($parJour[$date] ?? 0)];
        }
        return $resultat;
    }
}

?>
