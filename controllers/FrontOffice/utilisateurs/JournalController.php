<?php

require_once __DIR__ . '/../../../config/utilisateurs.php';  // on charge le fichier config.php
require_once __DIR__ . '/../../../config/Securite.php';  // on charge le fichier Securite.php

// Journal des connexions : chaque tentative (réussie ou non) est enregistrée
class JournalController
{
    public function ajouter($idUtilisateur, $email, $succes, $motif)
    {
        config::getConnexion()->prepare(
            "INSERT INTO journal_connexion (idUtilisateur, email, succes, motif, ip, navigateur)
             VALUES (:id, :email, :succes, :motif, :ip, :nav)"
        )->execute([
            'id' => $idUtilisateur, 'email' => substr(strtolower(trim($email)), 0, 120), 'succes' => $succes ? 1 : 0,
            'motif' => $motif, 'ip' => Securite::ip(), 'nav' => Securite::navigateur()
        ]);
    }

    // Liste avec filtres : resultat (succes / echec), q (e-mail), limite
    public function lister($filtres = [])
    {
        $sql = "SELECT j.*, u.nom, u.prenom, u.avatar, r.nom AS nomRole, r.couleur AS couleurRole
                FROM journal_connexion j
                LEFT JOIN utilisateur u ON u.idUtilisateur = j.idUtilisateur
                LEFT JOIN role r ON r.idRole = u.idRole
                WHERE 1 = 1";
        $params = [];  // tableau vide au départ
        if (($filtres['resultat'] ?? '') === 'succes') $sql .= " AND j.succes = 1";
        if (($filtres['resultat'] ?? '') === 'echec')  $sql .= " AND j.succes = 0";
        if (!empty($filtres['q'])) {
            $sql .= " AND j.email LIKE :q";
            $params['q'] = '%' . $filtres['q'] . '%';
        }
        if (!empty($filtres['idUtilisateur'])) {
            $sql .= " AND j.idUtilisateur = :u";
            $params['u'] = (int) $filtres['idUtilisateur'];
        }
        $sql .= " ORDER BY j.dateConnexion DESC, j.idJournal DESC LIMIT " . (int) ($filtres['limite'] ?? 100);

        $req = config::getConnexion()->prepare($sql);  // requête préparée : les valeurs sont envoyées à part (anti injection SQL)
        $req->execute($params);  // on exécute la requête avec ses valeurs
        return $req->fetchAll();  // on récupère toutes les lignes
    }

    public function statistiques()
    {
        $db = config::getConnexion();
        return [
            'reussies24h' => (int) $db->query("SELECT COUNT(*) FROM journal_connexion WHERE succes = 1 AND dateConnexion >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetchColumn(),
            'echecs24h'   => (int) $db->query("SELECT COUNT(*) FROM journal_connexion WHERE succes = 0 AND dateConnexion >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetchColumn(),
            'total'       => (int) $db->query("SELECT COUNT(*) FROM journal_connexion")->fetchColumn(),
        ];
    }
}

?>
