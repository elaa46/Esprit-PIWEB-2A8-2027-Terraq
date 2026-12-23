<?php
// =========================================================
// LocationController : requêtes PDO, contrôle de saisie et règles métier des locations
// Règle avancée : DISPONIBILITÉ sur la période + MONTANT calculé (remise longue durée)
// =========================================================
require_once __DIR__ . '/../../../config/location.php';
require_once __DIR__ . '/../../../models/location/Location.php';
require_once __DIR__ . '/../../../models/location/Materiel.php';

class LocationController
{
    private $db;

    public function __construct() { $this->db = config::getConnexion(); }

    /** Locations avec le nom du matériel (INNER JOIN). $idUtilisateur = null → toutes (BackOffice) */
    public function liste($idUtilisateur = null, $statut = '', $recherche = '')
    {
        $sql = 'SELECT l.*, m.nom AS nomMateriel, m.prixJour
                FROM location l INNER JOIN materiel m ON m.idMateriel = l.idMateriel WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND l.idUtilisateur = :u';
            $params['u'] = (int) $idUtilisateur;
        }
        if (in_array($statut, Location::STATUTS, true)) {
            $sql .= ' AND l.statut = :s';
            $params['s'] = $statut;
        }
        if ($recherche !== '') {
            $sql .= ' AND (m.nom LIKE :q1 OR l.nomClient LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $recherche . '%';
        }
        $sql .= ' ORDER BY l.dateDebut DESC, l.idLocation DESC';
        $req = $this->db->prepare($sql);
        $req->execute($params);
        return array_map([Location::class, 'depuisLigne'], $req->fetchAll());
    }

    public function trouver($id)
    {
        $req = $this->db->prepare('SELECT l.*, m.nom AS nomMateriel, m.prixJour FROM location l
                                   INNER JOIN materiel m ON m.idMateriel = l.idMateriel WHERE l.idLocation = :id');
        $req->execute(['id' => (int) $id]);
        $l = $req->fetch();
        return $l ? Location::depuisLigne($l) : null;
    }

    /**
     * RÈGLE AVANCÉE 1 : exemplaires déjà réservés pour ce matériel sur la période demandée.
     * Deux périodes se chevauchent si (début1 <= fin2) ET (fin1 >= début2). Les locations annulées ne comptent pas.
     * On prend le jour le plus chargé de la période.
     */
    public function quantiteReservee($idMateriel, $debut, $fin, $sauf = 0)
    {
        $req = $this->db->prepare("SELECT dateDebut, dateFin, quantite FROM location
                                   WHERE idMateriel = :m AND statut <> 'Annulée' AND idLocation <> :sauf
                                   AND dateDebut <= :fin AND dateFin >= :debut");
        $req->execute(['m' => (int) $idMateriel, 'sauf' => (int) $sauf, 'debut' => $debut, 'fin' => $fin]);
        $lignes = $req->fetchAll();
        $max = 0;
        for ($j = strtotime($debut); $j <= strtotime($fin); $j += 86400) {   // jour par jour
            $jour = date('Y-m-d', $j);
            $total = 0;
            foreach ($lignes as $l) {
                if ($l['dateDebut'] <= $jour && $l['dateFin'] >= $jour) {
                    $total += (int) $l['quantite'];
                }
            }
            $max = max($max, $total);
        }
        return $max;
    }

    /** Plus grand nombre d'exemplaires réservés en même temps à partir d'aujourd'hui (pour modifier le stock) */
    public function quantiteMaxReservee($idMateriel)
    {
        $req = $this->db->prepare("SELECT MAX(dateFin) FROM location WHERE idMateriel = :m AND statut <> 'Annulée' AND dateFin >= CURDATE()");
        $req->execute(['m' => (int) $idMateriel]);
        $fin = $req->fetchColumn();
        return $fin ? $this->quantiteReservee($idMateriel, date('Y-m-d'), $fin) : 0;
    }

    /** RÈGLE AVANCÉE 2 : montant = jours × prix/jour × quantité, avec 10 % de remise dès 7 jours */
    public static function calculerMontant($prixJour, $quantite, $nbJours)
    {
        $montant = $prixJour * $quantite * $nbJours;
        if ($nbJours >= REMISE_DUREE_JOURS) {
            $montant *= (1 - REMISE_TAUX);
        }
        return round($montant, 2);
    }

    /** Contrôle de saisie PHP + règles métier. Renvoie [Location, erreurs] */
    public function valider(array $p, array $compte, $id = 0, $nomClient = null)
    {
        $loc = new Location($id ?: null, (int) ($p['idMateriel'] ?? 0), $compte['id'],
            $nomClient ?? terraqNomComplet(), (int) ($p['quantite'] ?? 0),
            trim((string) ($p['dateDebut'] ?? '')), trim((string) ($p['dateFin'] ?? '')));
        $e = [];
        $materiel = (new MaterielController())->trouver($loc->getIdMateriel());
        if (!$materiel || !$materiel->isDisponible()) {
            $e['idMateriel'] = 'Choisissez un matériel disponible.';
        }
        $debut = DateTime::createFromFormat('!Y-m-d', $loc->getDateDebut());
        $fin = DateTime::createFromFormat('!Y-m-d', $loc->getDateFin());
        if (!$debut || $debut->format('Y-m-d') !== $loc->getDateDebut()) {
            $e['dateDebut'] = 'Date de début invalide.';
        } elseif ($loc->getDateDebut() < date('Y-m-d') && !$id) {
            $e['dateDebut'] = 'La location ne peut pas commencer dans le passé.';
        }
        if (!$fin || $fin->format('Y-m-d') !== $loc->getDateFin()) {
            $e['dateFin'] = 'Date de fin invalide.';
        } elseif (empty($e['dateDebut']) && $loc->getDateFin() < $loc->getDateDebut()) {
            $e['dateFin'] = 'La date de fin doit être après la date de début.';
        } elseif (empty($e['dateDebut']) && $loc->getNbJours() > DUREE_MAX_JOURS) {
            $e['dateFin'] = 'Une location dure au maximum ' . DUREE_MAX_JOURS . ' jours.';
        }
        if ($loc->getQuantite() < 1) {
            $e['quantite'] = 'Quantité invalide (au moins 1).';
        }
        // Règle avancée : assez d'exemplaires libres sur TOUTE la période ?
        if (!$e && $materiel) {
            $reserve = $this->quantiteReservee($loc->getIdMateriel(), $loc->getDateDebut(), $loc->getDateFin(), (int) $id);
            $libre = $materiel->getQuantiteTotale() - $reserve;
            if ($loc->getQuantite() > $libre) {
                $e['quantite'] = $libre > 0
                    ? "Seulement $libre exemplaire(s) libre(s) sur cette période."
                    : 'Ce matériel est déjà entièrement réservé sur cette période.';
            }
        }
        if (!$e && $materiel) {
            $loc->setMontant(self::calculerMontant($materiel->getPrixJour(), $loc->getQuantite(), $loc->getNbJours()));
        }
        return [$loc, $e];
    }

    public function enregistrer(Location $l)
    {
        if ($l->getIdLocation()) {
            $req = $this->db->prepare('UPDATE location SET idMateriel = :m, quantite = :q, dateDebut = :d, dateFin = :f, montant = :mt
                                       WHERE idLocation = :id');
            $req->execute(['m' => $l->getIdMateriel(), 'q' => $l->getQuantite(), 'd' => $l->getDateDebut(),
                           'f' => $l->getDateFin(), 'mt' => $l->getMontant(), 'id' => $l->getIdLocation()]);
            return;
        }
        $req = $this->db->prepare('INSERT INTO location (idMateriel, idUtilisateur, nomClient, quantite, dateDebut, dateFin, montant, statut)
                                   VALUES (:m, :u, :n, :q, :d, :f, :mt, :s)');
        $req->execute(['m' => $l->getIdMateriel(), 'u' => $l->getIdUtilisateur(), 'n' => $l->getNomClient(), 'q' => $l->getQuantite(),
                       'd' => $l->getDateDebut(), 'f' => $l->getDateFin(), 'mt' => $l->getMontant(), 's' => 'En attente']);
    }

    public function changerStatut($id, $statut)
    {
        if (!in_array($statut, Location::STATUTS, true)) {
            return false;
        }
        $this->db->prepare('UPDATE location SET statut = :s WHERE idLocation = :id')->execute(['s' => $statut, 'id' => (int) $id]);
        return true;
    }

    public function supprimer($id)
    {
        $this->db->prepare('DELETE FROM location WHERE idLocation = :id')->execute(['id' => (int) $id]);
    }

    /** Chiffres du tableau de bord (BackOffice) */
    public function statistiques()
    {
        return $this->db->query("SELECT
                COUNT(*) AS total,
                COALESCE(SUM(statut = 'En attente'), 0) AS enAttente,
                COALESCE(SUM(statut <> 'Annulée' AND CURDATE() BETWEEN dateDebut AND dateFin), 0) AS enCours,
                COALESCE(SUM(CASE WHEN statut = 'Confirmée' THEN montant ELSE 0 END), 0) AS chiffre
            FROM location")->fetch();
    }
}
