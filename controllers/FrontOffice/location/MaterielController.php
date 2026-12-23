<?php
// =========================================================
// MaterielController : requêtes PDO, contrôle de saisie et règles métier du matériel
// =========================================================
require_once __DIR__ . '/../../../config/location.php';
require_once __DIR__ . '/../../../models/location/Materiel.php';
require_once __DIR__ . '/LocationController.php';

class MaterielController
{
    private $db;

    public function __construct() { $this->db = config::getConnexion(); }

    /**
     * Liste du matériel + exemplaires loués aujourd'hui + nombre de locations (LEFT JOIN + GROUP BY)
     * $seulementDisponibles = true pour le FrontOffice
     */
    public function liste($recherche = '', $categorie = '', $seulementDisponibles = false)
    {
        $sql = "SELECT m.*,
                       COALESCE(SUM(CASE WHEN l.statut <> 'Annulée' AND CURDATE() BETWEEN l.dateDebut AND l.dateFin
                                         THEN l.quantite ELSE 0 END), 0) AS quantiteLouee,
                       COUNT(l.idLocation) AS nbLocations
                FROM materiel m
                LEFT JOIN location l ON l.idMateriel = m.idMateriel
                WHERE 1 = 1";
        $params = [];
        if ($recherche !== '') {
            $sql .= ' AND (m.nom LIKE :q1 OR m.description LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $recherche . '%';
        }
        if (in_array($categorie, Materiel::CATEGORIES, true)) {
            $sql .= ' AND m.categorie = :c';
            $params['c'] = $categorie;
        }
        if ($seulementDisponibles) {
            $sql .= ' AND m.disponible = 1';
        }
        $sql .= ' GROUP BY m.idMateriel ORDER BY m.categorie, m.nom';
        $req = $this->db->prepare($sql);
        $req->execute($params);
        return array_map([Materiel::class, 'depuisLigne'], $req->fetchAll());
    }

    public function trouver($id)
    {
        $req = $this->db->prepare('SELECT m.*, 0 AS quantiteLouee, 0 AS nbLocations FROM materiel m WHERE m.idMateriel = :id');
        $req->execute(['id' => (int) $id]);
        $l = $req->fetch();
        return $l ? Materiel::depuisLigne($l) : null;
    }

    /** Contrôle de saisie PHP. Renvoie [Materiel, erreurs] */
    public function valider(array $p, $id = 0)
    {
        $prix = str_replace(',', '.', trim((string) ($p['prixJour'] ?? '')));
        $m = new Materiel($id ?: null, (string) ($p['nom'] ?? ''), (string) ($p['categorie'] ?? ''), (string) ($p['description'] ?? ''),
            is_numeric($prix) ? $prix : 0, (int) ($p['quantiteTotale'] ?? 0), !empty($p['disponible']));
        $e = [];
        $n = mb_strlen($m->getNom(), 'UTF-8');
        if ($n < 3 || $n > 100) {
            $e['nom'] = 'Le nom doit contenir de 3 à 100 caractères.';
        } else {
            $req = $this->db->prepare('SELECT COUNT(*) FROM materiel WHERE nom = :n AND idMateriel <> :id');
            $req->execute(['n' => $m->getNom(), 'id' => (int) $id]);
            if ((int) $req->fetchColumn() > 0) {
                $e['nom'] = 'Un matériel porte déjà ce nom.';
            }
        }
        if (!in_array($m->getCategorie(), Materiel::CATEGORIES, true)) {
            $e['categorie'] = 'Choisissez une catégorie.';
        }
        if (mb_strlen($m->getDescription(), 'UTF-8') > 500) {
            $e['description'] = '500 caractères au maximum.';
        }
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $prix) || (float) $prix <= 0) {
            $e['prixJour'] = 'Prix par jour invalide (nombre > 0).';
        }
        if ($m->getQuantiteTotale() < 1 || $m->getQuantiteTotale() > 100) {
            $e['quantiteTotale'] = 'Entre 1 et 100 exemplaires.';
        } elseif ($id) {
            // Règle métier : on ne descend pas sous le nombre d'exemplaires déjà réservés sur une même période à venir
            $max = (new LocationController())->quantiteMaxReservee((int) $id);
            if ($m->getQuantiteTotale() < $max) {
                $e['quantiteTotale'] = "Impossible : $max exemplaire(s) sont déjà réservés en même temps.";
            }
        }
        return [$m, $e];
    }

    public function enregistrer(Materiel $m)
    {
        $v = ['n' => $m->getNom(), 'c' => $m->getCategorie(), 'd' => $m->getDescription(), 'p' => $m->getPrixJour(),
              'q' => $m->getQuantiteTotale(), 'disp' => $m->isDisponible() ? 1 : 0];
        if ($m->getIdMateriel()) {
            $req = $this->db->prepare('UPDATE materiel SET nom = :n, categorie = :c, description = :d, prixJour = :p,
                                       quantiteTotale = :q, disponible = :disp WHERE idMateriel = :id');
            $req->execute($v + ['id' => $m->getIdMateriel()]);
            return;
        }
        $req = $this->db->prepare('INSERT INTO materiel (nom, categorie, description, prixJour, quantiteTotale, disponible)
                                   VALUES (:n, :c, :d, :p, :q, :disp)');
        $req->execute($v);
    }

    /** Règle métier : on ne supprime pas un matériel qui a des locations (historique) */
    public function supprimer($id)
    {
        $req = $this->db->prepare('SELECT COUNT(*) FROM location WHERE idMateriel = :id');
        $req->execute(['id' => (int) $id]);
        if ((int) $req->fetchColumn() > 0) {
            return 'Ce matériel a des locations : rendez-le indisponible au lieu de le supprimer.';
        }
        $this->db->prepare('DELETE FROM materiel WHERE idMateriel = :id')->execute(['id' => (int) $id]);
        return null;
    }
}
