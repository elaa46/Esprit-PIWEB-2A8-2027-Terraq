<?php

require_once __DIR__ . '/../../../config/utilisateurs.php';  // on charge le fichier config.php
require_once __DIR__ . '/../../../models/utilisateurs/Role.php';  // on charge le fichier Role.php

// Toutes les requêtes SQL sur les rôles et leurs permissions
class RoleController
{
    // Contrôle de saisie d'un rôle (déplacé ici depuis le modèle). Renvoie [champ => message]
    public function validerRole(Role $r)
    {
        $erreurs = [];                                                                  // pas d'erreur au départ
        if (!preg_match('/^[A-Z][A-Z_]{2,29}$/', $r->getCode())) {                      // code en MAJUSCULES
            $erreurs['code'] = "Code en MAJUSCULES, 3 à 30 lettres (ex : CONSEILLER).";  // message d'erreur du champ « code »
        }
        if (mb_strlen($r->getNom()) < 3 || mb_strlen($r->getNom()) > 50) {              // longueur du nom
            $erreurs['nom'] = "Le nom doit contenir entre 3 et 50 caractères.";  // message d'erreur du champ « nom »
        }
        if (mb_strlen($r->getDescription()) < 10 || mb_strlen($r->getDescription()) > 255) { // description
            $erreurs['description'] = "La description doit contenir entre 10 et 255 caractères.";  // message d'erreur du champ « description »
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $r->getCouleur())) {                     // couleur #RRGGBB
            $erreurs['couleur'] = "Couleur invalide.";  // message d'erreur du champ « couleur »
        }
        if (empty($r->getPermissions())) {                                              // règle : au moins une permission
            $erreurs['permissions'] = "Cochez au moins une permission.";  // message d'erreur du champ « permissions »
        }
        return $erreurs;  // on renvoie les erreurs (vide = tout est bon)
    }

    // Rôles avec le nombre d'utilisateurs et de permissions (jointures + GROUP BY)
    public function lister()
    {
        return config::getConnexion()->query(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM utilisateur u WHERE u.idRole = r.idRole) AS nbUtilisateurs,
                    (SELECT COUNT(*) FROM role_permission rp WHERE rp.idRole = r.idRole) AS nbPermissions
             FROM role r ORDER BY r.accesBackOffice DESC, r.idRole"
        )->fetchAll();  // on récupère toutes les lignes
    }

    public function getRole($id)
    {
        $req = config::getConnexion()->prepare(
            "SELECT r.*, (SELECT COUNT(*) FROM utilisateur u WHERE u.idRole = r.idRole) AS nbUtilisateurs
             FROM role r WHERE r.idRole = :id"
        );
        $req->execute(['id' => $id]);  // on exécute la requête avec ses valeurs
        $role = $req->fetch();  // on récupère une ligne (ou false)
        if ($role) {
            $role['permissions'] = $this->idsPermissions($id);
        }
        return $role;
    }

    public function getParCode($code)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM role WHERE code = :c");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['c' => $code]);  // on exécute la requête avec ses valeurs
        return $req->fetch();  // on récupère une ligne (ou false)
    }

    // Toutes les permissions, regroupées par groupe : ['Administration' => [...], ...]
    public function toutesLesPermissions()
    {
        $groupes = [];  // tableau vide au départ
        foreach (config::getConnexion()->query("SELECT * FROM permission ORDER BY groupe, idPermission")->fetchAll() as $p) {  // on récupère toutes les lignes
            $groupes[$p['groupe']][] = $p;
        }
        return $groupes;
    }

    public function idsPermissions($idRole)
    {
        $req = config::getConnexion()->prepare("SELECT idPermission FROM role_permission WHERE idRole = :id");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['id' => $idRole]);  // on exécute la requête avec ses valeurs
        return array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));  // on récupère toutes les lignes
    }

    // Codes des permissions d'un rôle (ex : ['profil.modifier', 'boutique.acheter'])
    public function codesPermissions($idRole)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.code FROM permission p JOIN role_permission rp ON rp.idPermission = p.idPermission WHERE rp.idRole = :id"
        );
        $req->execute(['id' => $idRole]);  // on exécute la requête avec ses valeurs
        return $req->fetchAll(PDO::FETCH_COLUMN);  // on récupère toutes les lignes
    }

    // Permissions détaillées d'un rôle (pour "Mes accès" dans le profil)
    public function permissionsDetaillees($idRole)
    {
        $req = config::getConnexion()->prepare(
            "SELECT p.* FROM permission p JOIN role_permission rp ON rp.idPermission = p.idPermission
             WHERE rp.idRole = :id ORDER BY p.groupe, p.idPermission"
        );
        $req->execute(['id' => $idRole]);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    public function existe($champ, $valeur, $idExclu = 0)
    {
        $champ = $champ === 'code' ? 'code' : 'nom';   // liste blanche : jamais de nom de colonne venant de l'utilisateur
        $req = config::getConnexion()->prepare("SELECT COUNT(*) FROM role WHERE $champ = :v AND idRole <> :id");  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute(['v' => $valeur, 'id' => $idExclu]);  // on exécute la requête avec ses valeurs
        return $req->fetchColumn() > 0;  // on récupère une seule valeur
    }

    // Ajout du rôle + de ses permissions dans une transaction
    public function ajouter(Role $r)
    {
        $db = config::getConnexion();
        $db->beginTransaction();  // début de transaction : tout réussit ou rien n'est enregistré
        $db->prepare(
            "INSERT INTO role (code, nom, description, couleur, accesBackOffice) VALUES (:code, :nom, :d, :c, :bo)"
        )->execute(['code' => $r->getCode(), 'nom' => $r->getNom(), 'd' => $r->getDescription(),
                    'c' => $r->getCouleur(), 'bo' => $r->getAccesBackOffice()]);
        $id = (int) $db->lastInsertId();  // identifiant de la ligne qu'on vient d'ajouter
        $this->enregistrerPermissions($id, $r->getPermissions());
        $db->commit();  // on valide la transaction
        return $id;
    }

    public function modifier(Role $r)
    {
        $db = config::getConnexion();
        $db->beginTransaction();  // début de transaction : tout réussit ou rien n'est enregistré
        $db->prepare(
            "UPDATE role SET code = :code, nom = :nom, description = :d, couleur = :c, accesBackOffice = :bo WHERE idRole = :id"
        )->execute(['code' => $r->getCode(), 'nom' => $r->getNom(), 'd' => $r->getDescription(),
                    'c' => $r->getCouleur(), 'bo' => $r->getAccesBackOffice(), 'id' => $r->getIdRole()]);
        $db->prepare("DELETE FROM role_permission WHERE idRole = :id")->execute(['id' => $r->getIdRole()]);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $this->enregistrerPermissions($r->getIdRole(), $r->getPermissions());
        $db->commit();  // on valide la transaction
    }

    private function enregistrerPermissions($idRole, $ids)
    {
        $req = config::getConnexion()->prepare(
            "INSERT INTO role_permission (idRole, idPermission) SELECT :r, idPermission FROM permission WHERE idPermission = :p"
        );
        foreach ($ids as $idPermission) {  // on parcourt chaque élément de $ids
            $req->execute(['r' => $idRole, 'p' => $idPermission]);  // on exécute la requête avec ses valeurs
        }
    }

    // Règles métier : un rôle système ou un rôle encore utilisé ne peut pas être supprimé
    public function supprimer($id)
    {
        $role = $this->getRole($id);
        if (!$role) return [false, "Rôle introuvable."];
        if ($role['systeme']) return [false, "« " . $role['nom'] . " » est un rôle de base de TERRAQ : il ne peut pas être supprimé."];
        if ($role['nbUtilisateurs'] > 0) {
            return [false, "Impossible : " . $role['nbUtilisateurs'] . " utilisateur(s) ont encore le rôle « " . $role['nom'] . " ». Changez d'abord leur rôle."];
        }
        config::getConnexion()->prepare("DELETE FROM role WHERE idRole = :id")->execute(['id' => $id]);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        return [true, "Rôle « " . $role['nom'] . " » supprimé."];
    }
}

?>
