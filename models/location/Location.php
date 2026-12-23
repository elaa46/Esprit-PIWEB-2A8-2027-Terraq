<?php
// =========================================================
// Location : la location d'un matériel par un membre TERRAQ
// POO : attributs privés + getters/setters
// Clé étrangère : idMateriel → materiel (jointure Matériel 1 — N Location)
// =========================================================
class Location
{
    const STATUTS = ['En attente', 'Confirmée', 'Annulée'];

    private $idLocation;
    private $idMateriel;
    private $idUtilisateur;
    private $nomClient;
    private $quantite;
    private $dateDebut;
    private $dateFin;
    private $montant = 0;
    private $statut = 'En attente';
    private $nomMateriel = '';   // rempli par la jointure
    private $prixJour = 0;       // rempli par la jointure

    public function __construct($idLocation = null, $idMateriel = 0, $idUtilisateur = 0, $nomClient = '', $quantite = 1,
                                $dateDebut = '', $dateFin = '', $montant = 0, $statut = 'En attente')
    {
        $this->idLocation = $idLocation;
        $this->idMateriel = (int) $idMateriel;
        $this->idUtilisateur = (int) $idUtilisateur;
        $this->nomClient = trim($nomClient);
        $this->quantite = (int) $quantite;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
        $this->montant = (float) $montant;
        $this->statut = $statut;
    }

    public static function depuisLigne(array $l)
    {
        $loc = new Location((int) $l['idLocation'], (int) $l['idMateriel'], (int) $l['idUtilisateur'], $l['nomClient'],
            (int) $l['quantite'], $l['dateDebut'], $l['dateFin'], $l['montant'], $l['statut']);
        $loc->setNomMateriel($l['nomMateriel'] ?? '');
        $loc->setPrixJour($l['prixJour'] ?? 0);
        return $loc;
    }

    public function getIdLocation() { return $this->idLocation; }
    public function setIdLocation($id) { $this->idLocation = $id; }

    public function getIdMateriel() { return $this->idMateriel; }
    public function setIdMateriel($id) { $this->idMateriel = (int) $id; }

    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function setIdUtilisateur($id) { $this->idUtilisateur = (int) $id; }

    public function getNomClient() { return $this->nomClient; }
    public function setNomClient($n) { $this->nomClient = trim($n); }

    public function getQuantite() { return $this->quantite; }
    public function setQuantite($q) { $this->quantite = (int) $q; }

    public function getDateDebut() { return $this->dateDebut; }
    public function setDateDebut($d) { $this->dateDebut = $d; }

    public function getDateFin() { return $this->dateFin; }
    public function setDateFin($d) { $this->dateFin = $d; }

    public function getMontant() { return $this->montant; }
    public function setMontant($m) { $this->montant = (float) $m; }

    public function getStatut() { return $this->statut; }
    public function setStatut($s) { $this->statut = $s; }

    public function getNomMateriel() { return $this->nomMateriel; }
    public function setNomMateriel($n) { $this->nomMateriel = $n; }

    public function getPrixJour() { return $this->prixJour; }
    public function setPrixJour($p) { $this->prixJour = (float) $p; }

    /** Nombre de jours (le premier et le dernier jour comptent) */
    public function getNbJours()
    {
        if (!$this->dateDebut || !$this->dateFin) {
            return 0;
        }
        return (int) ((strtotime($this->dateFin) - strtotime($this->dateDebut)) / 86400) + 1;
    }

    /** Période calculée à partir des dates : à venir / en cours / terminée */
    public function getPeriode()
    {
        $aujourdhui = date('Y-m-d');
        if ($this->statut === 'Annulée') return 'annulée';
        if ($aujourdhui < $this->dateDebut) return 'à venir';
        if ($aujourdhui > $this->dateFin) return 'terminée';
        return 'en cours';
    }

    /** Le membre peut encore modifier ou annuler sa location (pas commencée, pas annulée) */
    public function estModifiable()
    {
        return $this->statut !== 'Annulée' && date('Y-m-d') < $this->dateDebut;
    }
}
