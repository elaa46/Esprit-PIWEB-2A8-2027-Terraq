<?php
/** Modèle Pratique durable (table « enfant » : clé étrangère vers exploitation) */
class Pratique
{
    public const CATEGORIES = ['Eau', 'Sol', 'Biodiversité', 'Énergie'];
    public const STATUTS    = ['Planifiée', 'En cours', 'Réalisée'];
    private const SORT_COLS = [
        'titre' => 'p.titre', 'categorie' => 'p.categorie', 'exploitation' => 'e.nom',
        'date' => 'p.date_application', 'statut' => 'p.statut',
    ];
    private const JOIN = 'FROM pratique p INNER JOIN exploitation e ON e.id = p.exploitation_id';
    private PDO $db;

    public function __construct() { $this->db = config::getConnexion(); }

    /** Jointure pratique ↔ exploitation avec recherche, filtres et tri */
    public function search(array $f = []): array
    {
        $sql = 'SELECT p.*, e.nom AS exploitation_nom, e.localisation ' . self::JOIN . ' WHERE 1=1';
        $params = [];
        $sql .= ExploitationDurable::scope('e', $params);
        if (($f['q'] ?? '') !== '') {
            $sql .= ' AND (p.titre LIKE :q1 OR e.nom LIKE :q2)';
            $params[':q1'] = $params[':q2'] = '%' . $f['q'] . '%';
        }
        if (in_array($f['categorie'] ?? '', self::CATEGORIES, true)) { $sql .= ' AND p.categorie = :cat'; $params[':cat'] = $f['categorie']; }
        if (in_array($f['statut'] ?? '', self::STATUTS, true))       { $sql .= ' AND p.statut = :statut'; $params[':statut'] = $f['statut']; }
        if ((int)($f['exploitation'] ?? 0) > 0)                       { $sql .= ' AND p.exploitation_id = :exp'; $params[':exp'] = (int)$f['exploitation']; }

        $col = self::SORT_COLS[$f['sort'] ?? 'date'] ?? 'p.date_application';
        $dir = strtolower($f['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
        $sql .= " ORDER BY $col $dir, p.id DESC" . list_limit($f);

        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $params = ['id' => $id];
        $st = $this->db->prepare('SELECT p.*, e.nom AS exploitation_nom, e.localisation, e.superficie ' . self::JOIN . ' WHERE p.id = :id' . ExploitationDurable::scope('e', $params));
        $st->execute($params);
        return $st->fetch() ?: null;
    }

    public function byExploitation(int $exploitationId): array
    {
        $params = ['id' => $exploitationId];
        $sql = 'SELECT p.*, e.nom AS exploitation_nom ' . self::JOIN . ' WHERE p.exploitation_id = :id' . ExploitationDurable::scope('e', $params);
        $st = $this->db->prepare($sql . ' ORDER BY p.date_application DESC');
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Ajout : reçoit un objet PratiqueEntite */
    public function create(PratiqueEntite $p): int
    {
        $params = $this->bind($p);
        $sql = 'INSERT INTO pratique (titre, categorie, statut, date_application, description, exploitation_id)
                SELECT :titre, :cat, :statut, :date, :descr, e.id FROM exploitation e WHERE e.id = :exp';
        $st = $this->db->prepare($sql . ExploitationDurable::scope('e', $params));
        $st->execute($params);
        return $st->rowCount() ? (int)$this->db->lastInsertId() : 0;
    }

    /** Le verrou sur l'exploitation évite les ajouts répétés d'une recommandation. */
    public function createRecommended(PratiqueEntite $p): int
    {
        $this->db->beginTransaction();
        try {
            $params = ['id' => $p->getIdExploitation()];
            $sql = 'SELECT e.id FROM exploitation e WHERE e.id = :id' . ExploitationDurable::scope('e', $params);
            $st = $this->db->prepare($sql . ' FOR UPDATE');
            $st->execute($params);
            if (!$st->fetchColumn()) {
                $this->db->rollBack();
                return 0;
            }

            $existing = $this->byExploitation($p->getIdExploitation());
            if (Recommandation::alreadyRegistered($p->getTitre(), $existing)) {
                $this->db->rollBack();
                return 0;
            }

            $id = $this->create($p);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Modification : reçoit un objet PratiqueEntite */
    public function update(PratiqueEntite $p): bool
    {
        $params = $this->bind($p) + ['id' => $p->getId()];
        $sql = 'UPDATE pratique p JOIN exploitation e ON e.id = p.exploitation_id
                JOIN exploitation destination ON destination.id = :exp
                SET p.titre=:titre, p.categorie=:cat, p.statut=:statut, p.date_application=:date,
                p.description=:descr, p.exploitation_id=destination.id WHERE p.id=:id';
        $sql .= ExploitationDurable::scope('e', $params);
        $sql .= ExploitationDurable::scope('destination', $params, 'agriculteur_destination');
        $st = $this->db->prepare($sql);
        return $st->execute($params);
    }

    public function delete(int $id): bool
    {
        $params = ['id' => $id];
        $st = $this->db->prepare('DELETE p FROM pratique p JOIN exploitation e ON e.id = p.exploitation_id WHERE p.id = :id' . ExploitationDurable::scope('e', $params));
        $st->execute($params);
        return $st->rowCount() > 0;
    }

    /** Valeurs de la requête préparée, lues avec les getters de l'objet */
    private function bind(PratiqueEntite $p): array
    {
        return [':titre' => $p->getTitre(), ':cat' => $p->getCategorie(), ':statut' => $p->getStatut(),
                ':date' => $p->getDateApplication(), ':descr' => $p->getDescription(), ':exp' => $p->getIdExploitation()];
    }

    // ---------- Statistiques ----------
    public function stats(): array
    {
        $params = [];
        $sql = "SELECT COUNT(*) AS total,
                COALESCE(SUM(p.statut='Réalisée'),0)  AS realisees,
                COALESCE(SUM(p.statut='En cours'),0)  AS en_cours,
                COALESCE(SUM(p.statut='Planifiée'),0) AS planifiees " . self::JOIN . ' WHERE 1=1';
        $st = $this->db->prepare($sql . ExploitationDurable::scope('e', $params));
        $st->execute($params);
        $r = $st->fetch();
        return array_map('intval', $r);
    }

    public function parCategorie(): array
    {
        return $this->db->query('SELECT categorie, COUNT(*) AS nb FROM pratique GROUP BY categorie ORDER BY nb DESC')->fetchAll();
    }

    /** Actions « Planifiée » dont la date est dépassée */
    public function enRetard(): array
    {
        $st = $this->db->prepare("SELECT p.*, e.nom AS exploitation_nom " . self::JOIN .
            " WHERE p.statut = 'Planifiée' AND p.date_application < :today ORDER BY p.date_application");
        $st->execute([':today' => date('Y-m-d')]);
        return $st->fetchAll();
    }

    // ---------- Formulaires ----------
    public function sanitize(array $in): array
    {
        $date = trim(input_string($in, 'date_application'));
        return [
            'titre'            => trim(input_string($in, 'titre')),
            'categorie'        => input_string($in, 'categorie'),
            'statut'           => input_string($in, 'statut', 'Planifiée'),
            'date_application' => $date === '' ? null : $date,
            'description'      => trim(input_string($in, 'description')) ?: null,
            'exploitation_id'  => input_id($in, 'exploitation_id'),
        ];
    }

    /** Validation côté serveur (PHP) + règles métiers simples */
    public function validate(array $d, ExploitationDurable $expl): array
    {
        $e = [];
        $today = date('Y-m-d');

        if ($d['titre'] === '') $e['titre'] = 'Le titre est obligatoire.';
        elseif (str_len($d['titre']) < 3) $e['titre'] = 'Le titre doit contenir au moins 3 caractères.';
        elseif (str_len($d['titre']) > 150) $e['titre'] = 'Le titre ne doit pas dépasser 150 caractères.';
        elseif (!valid_label($d['titre'], 3))
            $e['titre'] = 'Le titre doit contenir au moins 3 lettres, sans symboles comme *, # ou @.';

        if (!in_array($d['categorie'], self::CATEGORIES, true)) $e['categorie'] = 'Veuillez choisir une catégorie.';
        if (!in_array($d['statut'], self::STATUTS, true))       $e['statut'] = 'Statut invalide.';

        if ($d['date_application'] !== null) {
            $dt = DateTime::createFromFormat('Y-m-d', $d['date_application']);
            if (!$dt || $dt->format('Y-m-d') !== $d['date_application']) $e['date_application'] = 'Date invalide.';
        }
        if (!isset($e['date_application']) && !isset($e['statut'])) {
            // Règle 1 : une action Planifiée ne peut pas avoir de date passée
            if ($d['statut'] === 'Planifiée' && $d['date_application'] !== null && $d['date_application'] < $today)
                $e['date_application'] = 'Une action planifiée ne peut pas avoir une date passée.';
            // Règle 2 : une action Réalisée exige une date
            if ($d['statut'] === 'Réalisée' && $d['date_application'] === null)
                $e['date_application'] = 'Une action réalisée exige une date.';
            // Règle 3 : une action Réalisée ne peut pas être datée dans le futur
            elseif ($d['statut'] === 'Réalisée' && $d['date_application'] > $today)
                $e['date_application'] = 'Une action réalisée ne peut pas avoir une date future.';
        }

        if ($d['exploitation_id'] <= 0 || !$expl->exists($d['exploitation_id'])) $e['exploitation_id'] = 'Veuillez choisir une exploitation.';
        if ($d['description'] !== null && str_len($d['description']) > 1000) $e['description'] = '1000 caractères maximum.';
        return $e;
    }
}
