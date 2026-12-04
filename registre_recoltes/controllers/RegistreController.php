<?php
// =========================================================
// RegistreController : requêtes PDO, contrôle de saisie (PHP) et règles métier
// du registre des récoltes d'UN agriculteur ($owner = id du compte TERRAQ).
// =========================================================
require_once __DIR__ . '/../models/Categorie.php';
require_once __DIR__ . '/../models/Recolte.php';

class RegistreController
{
    private $db;
    private $owner;   // propriétaire du registre (compte du module Utilisateurs)

    public function __construct($owner)
    {
        $this->db = config::getConnexion();
        $this->owner = (int) $owner;
    }

    // =====================================================
    // CATÉGORIES
    // =====================================================

    /** Catégories du registre + nombre de récoltes (LEFT JOIN + GROUP BY), indexées par id */
    public function categories()
    {
        $req = $this->db->prepare(
            'SELECT c.id, c.utilisateur_id, c.nom, COUNT(r.id) AS nb_recoltes
             FROM categorie_recolte c
             LEFT JOIN recolte r ON r.categorie_id = c.id
             WHERE c.utilisateur_id = :u
             GROUP BY c.id ORDER BY c.nom'
        );
        $req->execute(['u' => $this->owner]);
        $liste = [];
        foreach ($req->fetchAll() as $l) {
            $liste[(int) $l['id']] = Categorie::depuisLigne($l);
        }
        return $liste;
    }

    /** Contrôle de saisie d'une catégorie. Renvoie [Categorie, erreurs] */
    public function validerCategorie(array $post, $id = 0)
    {
        $c = new Categorie($id ?: null, $this->owner, (string) ($post['nom'] ?? ''));
        $erreurs = [];
        $longueur = mb_strlen($c->getNom(), 'UTF-8');
        if ($longueur < 2 || $longueur > 60) {
            $erreurs['nom'] = 'Le nom de catégorie doit contenir de 2 à 60 caractères.';
        } else {
            // Règle métier : deux catégories d'un même registre ne peuvent pas avoir le même nom
            $req = $this->db->prepare('SELECT COUNT(*) FROM categorie_recolte WHERE utilisateur_id = :u AND nom = :n AND id <> :id');
            $req->execute(['u' => $this->owner, 'n' => $c->getNom(), 'id' => (int) $id]);
            if ((int) $req->fetchColumn() > 0) {
                $erreurs['nom'] = 'Cette catégorie existe déjà dans votre registre.';
            }
        }
        return [$c, $erreurs];
    }

    public function enregistrerCategorie(Categorie $c)
    {
        if ($c->getId()) {
            $req = $this->db->prepare('UPDATE categorie_recolte SET nom = :n WHERE id = :id AND utilisateur_id = :u');
            $req->execute(['n' => $c->getNom(), 'id' => $c->getId(), 'u' => $this->owner]);
            return;
        }
        $req = $this->db->prepare('INSERT INTO categorie_recolte (utilisateur_id, nom) VALUES (:u, :n)');
        $req->execute(['u' => $this->owner, 'n' => $c->getNom()]);
    }

    /** Règle métier : on ne supprime pas une catégorie qui contient encore des récoltes */
    public function supprimerCategorie($id, array $categories)
    {
        if (!isset($categories[$id])) {
            return 'Catégorie introuvable.';
        }
        if ($categories[$id]->getNbRecoltes() > 0) {
            return 'Cette catégorie contient des récoltes : réaffectez-les avant de la supprimer.';
        }
        $req = $this->db->prepare('DELETE FROM categorie_recolte WHERE id = :id AND utilisateur_id = :u');
        $req->execute(['id' => $id, 'u' => $this->owner]);
        return null;
    }

    // =====================================================
    // RÉCOLTES
    // =====================================================

    /** Récoltes du registre avec le nom de leur catégorie (INNER JOIN), filtres et tri */
    public function recoltes($recherche = '', $idCategorie = 0, $tri = 'recent')
    {
        $sql = 'SELECT r.*, c.nom AS nom_categorie
                FROM recolte r
                INNER JOIN categorie_recolte c ON c.id = r.categorie_id
                WHERE r.utilisateur_id = :u';
        $params = ['u' => $this->owner];
        if ($recherche !== '') {
            $sql .= ' AND (r.culture LIKE :q1 OR r.parcelle LIKE :q2 OR c.nom LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $recherche . '%';
        }
        if ($idCategorie > 0) {
            $sql .= ' AND r.categorie_id = :c';
            $params['c'] = $idCategorie;
        }
        $ordres = [
            'recent' => 'r.date_recolte DESC, r.id DESC',
            'oldest' => 'r.date_recolte ASC, r.id ASC',
            'weight' => 'r.poids DESC, r.date_recolte DESC',
        ];
        $sql .= ' ORDER BY ' . ($ordres[$tri] ?? $ordres['recent']);  // tri choisi dans une liste fermée
        $req = $this->db->prepare($sql);
        $req->execute($params);
        $liste = [];
        foreach ($req->fetchAll() as $l) {
            $liste[(int) $l['id']] = Recolte::depuisLigne($l);
        }
        return $liste;
    }

    public function recolte($id)
    {
        $req = $this->db->prepare(
            'SELECT r.*, c.nom AS nom_categorie FROM recolte r
             INNER JOIN categorie_recolte c ON c.id = r.categorie_id
             WHERE r.id = :id AND r.utilisateur_id = :u'
        );
        $req->execute(['id' => (int) $id, 'u' => $this->owner]);
        $l = $req->fetch();
        return $l ? Recolte::depuisLigne($l) : null;
    }

    /** Contrôle de saisie d'une récolte (PHP). Renvoie [Recolte, erreurs] */
    public function validerRecolte(array $post, array $categories, $id = 0)
    {
        $poids = str_replace(',', '.', trim((string) ($post['poids'] ?? '')));
        $r = new Recolte($id ?: null, $this->owner, (int) ($post['categorie_id'] ?? 0),
            (string) ($post['culture'] ?? ''), (string) ($post['parcelle'] ?? ''),
            trim((string) ($post['date_recolte'] ?? '')), is_numeric($poids) ? $poids : 0, (string) ($post['notes'] ?? ''));
        $erreurs = [];

        if (!isset($categories[$r->getIdCategorie()])) {
            $erreurs['categorie_id'] = 'Choisissez une catégorie de votre registre.';
        }
        foreach (['culture' => $r->getCulture(), 'parcelle' => $r->getParcelle()] as $champ => $valeur) {
            $n = mb_strlen($valeur, 'UTF-8');
            if ($n < 2 || $n > 100) {
                $erreurs[$champ] = 'Entre 2 et 100 caractères.';
            }
        }
        // Règle métier : la date doit exister et ne pas être dans le futur
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $r->getDateRecolte());
        if (!$date || $date->format('Y-m-d') !== $r->getDateRecolte()) {
            $erreurs['date_recolte'] = 'Date invalide.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $erreurs['date_recolte'] = 'Une récolte ne peut pas être datée dans le futur.';
        }
        // Règle métier : poids strictement positif, 2 décimales au maximum
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $poids) || (float) $poids <= 0) {
            $erreurs['poids'] = 'Poids invalide (nombre > 0, 2 décimales au maximum).';
        }
        if (mb_strlen($r->getNotes(), 'UTF-8') > 1000) {
            $erreurs['notes'] = '1000 caractères au maximum.';
        }
        return [$r, $erreurs];
    }

    public function enregistrerRecolte(Recolte $r)
    {
        $valeurs = [
            'c' => $r->getIdCategorie(), 'cu' => $r->getCulture(), 'pa' => $r->getParcelle(),
            'd' => $r->getDateRecolte(), 'po' => $r->getPoids(), 'n' => $r->getNotes(), 'u' => $this->owner,
        ];
        if ($r->getId()) {
            $req = $this->db->prepare('UPDATE recolte SET categorie_id = :c, culture = :cu, parcelle = :pa, date_recolte = :d,
                                       poids = :po, notes = :n WHERE id = :id AND utilisateur_id = :u');
            $req->execute($valeurs + ['id' => $r->getId()]);
            return;
        }
        $req = $this->db->prepare('INSERT INTO recolte (categorie_id, culture, parcelle, date_recolte, poids, notes, utilisateur_id)
                                   VALUES (:c, :cu, :pa, :d, :po, :n, :u)');
        $req->execute($valeurs);
    }

    public function supprimerRecolte($id)
    {
        $req = $this->db->prepare('DELETE FROM recolte WHERE id = :id AND utilisateur_id = :u');
        $req->execute(['id' => (int) $id, 'u' => $this->owner]);
        return $req->rowCount() > 0;
    }

    // =====================================================
    // RÈGLE AVANCÉE : bilan de la récolte par catégorie
    // =====================================================

    /** Poids total, part (%) et dernière récolte de chaque catégorie (jointure + GROUP BY) */
    public function bilanParCategorie()
    {
        $req = $this->db->prepare(
            'SELECT c.nom, COUNT(r.id) AS nb, COALESCE(SUM(r.poids), 0) AS total, MAX(r.date_recolte) AS derniere
             FROM categorie_recolte c
             LEFT JOIN recolte r ON r.categorie_id = c.id
             WHERE c.utilisateur_id = :u
             GROUP BY c.id ORDER BY total DESC, c.nom'
        );
        $req->execute(['u' => $this->owner]);
        $lignes = $req->fetchAll();
        $somme = array_sum(array_map(function ($l) { return (float) $l['total']; }, $lignes));
        foreach ($lignes as &$l) {
            $l['part'] = $somme > 0 ? round((float) $l['total'] * 100 / $somme) : 0;
        }
        return $lignes;
    }

    // =====================================================
    // ADMINISTRATION : comptes AGRICULTEUR du module Utilisateurs
    // =====================================================
    public static function agriculteurs()
    {
        return terraqDbComptes()->query(
            "SELECT u.idUtilisateur AS id, CONCAT(u.prenom, ' ', u.nom) AS nom, u.email
             FROM utilisateur u INNER JOIN role r ON r.idRole = u.idRole
             WHERE r.code = 'AGRICULTEUR' AND u.statut = 'actif' ORDER BY u.nom, u.prenom"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
