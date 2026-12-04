<?php
declare(strict_types=1);

/** CRUD des parcelles. Chaque parcelle appartient à une exploitation. */
class ParcelleController
{
    private PDO $db;

    private const CULTURES = [
        'Fraises', 'Tomates', 'Pommes de terre', 'Olives', 'Blé',
        'Maïs', 'Carottes', 'Melon', 'Autre',
    ];

    private const TYPES_SOL = [
        'Sableux', 'Argileux', 'Limoneux', 'Calcaire', 'Humifère', 'Autre',
    ];

    public function __construct()
    {
        requireLogin();
        $this->db = Database::getConnection();
    }

    /** Les agriculteurs ne voient que leurs exploitations dans la liste déroulante. */
    private function listExploitations(): array
    {
        if (isAdmin()) {
            return $this->db->query(
                'SELECT id, nom, user_id FROM exploitation ORDER BY nom'
            )->fetchAll();
        }

        $stmt = $this->db->prepare(
            'SELECT id, nom, user_id FROM exploitation WHERE user_id = :uid ORDER BY nom'
        );
        $stmt->execute(['uid' => (int)currentUser()['id']]);
        return $stmt->fetchAll();
    }

    /** Lecture de toutes les parcelles avec jointure exploitation + utilisateur. */
    public function index(): void
    {
        $sql = 'SELECT p.*, e.nom AS exploitation_nom, u.name AS farmer_name
                FROM parcelle p
                INNER JOIN exploitation e ON e.id = p.exploitation_id
                INNER JOIN users u ON u.id = e.user_id';
        $params = [];

        if (!isAdmin()) {
            $sql .= ' WHERE e.user_id = :uid';
            $params['uid'] = (int)currentUser()['id'];
        }

        if (!empty($_GET['exploitation_id'])) {
            $sql .= isset($params['uid']) ? ' AND' : ' WHERE';
            $sql .= ' e.id = :eid';
            $params['eid'] = (int)$_GET['exploitation_id'];
        }

        $sql .= ' ORDER BY p.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $data = [
            'parcelles' => $stmt->fetchAll(),
            'exploitations' => $this->listExploitations(),
        ];

        if (isAdmin()) {
            render('parcelles/index', $data, 'Gestion des parcelles');
        } else {
            renderFarmerView('parcelles/index', $data, 'Mes parcelles');
        }
    }

    public function create(): void
    {
        $data = ['parcelle' => null, 'exploitations' => $this->listExploitations()];

        if (isAdmin()) {
            render('parcelles/form', $data, 'Ajouter une parcelle');
        } else {
            renderFarmerView('parcelles/form', $data, 'Ajouter une parcelle');
        }
    }

    /**
     * Validation serveur + règle métier.
     * La transaction verrouille l'exploitation avant de calculer la surface restante.
     */
    private function validatePost(?int $excludeId = null): ?array
    {
        $rawExploitationId = $_POST['exploitation_id'] ?? null;
        $exploitationId = filter_var(
            $rawExploitationId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $nom = trim((string)($_POST['nom'] ?? ''));
        $culture = trim((string)($_POST['culture'] ?? ''));
        $surface = $_POST['surface'] ?? '';
        $perimetre = $_POST['perimetre'] ?? '';
        $typeSol = trim((string)($_POST['type_sol'] ?? ''));

        $valid = $exploitationId !== false
            && validText($nom, 150)
            && validChoice($culture, self::CULTURES)
            && validChoice($typeSol, self::TYPES_SOL)
            && positiveNumber($surface)
            && positiveNumber($perimetre);

        if (!$valid) {
            flash(
                'Données invalides : vérifiez l’exploitation, le nom, la culture, le type de sol, '
                . 'et saisissez une surface et un périmètre strictement positifs.',
                'error'
            );
            return null;
        }

        $exploitationId = (int)$exploitationId;
        $this->db->beginTransaction();

        try {
            $sql = 'SELECT surface_totale FROM exploitation WHERE id = :id';
            $params = ['id' => $exploitationId];
            if (!isAdmin()) {
                $sql .= ' AND user_id = :uid';
                $params['uid'] = (int)currentUser()['id'];
            }
            $sql .= ' FOR UPDATE';

            $lock = $this->db->prepare($sql);
            $lock->execute($params);
            $totalSurface = $lock->fetchColumn();

            if ($totalSurface === false) {
                $this->db->rollBack();
                flash('Exploitation introuvable ou accès refusé.', 'error');
                return null;
            }

            $sumSql = 'SELECT COALESCE(SUM(surface), 0)
                       FROM parcelle WHERE exploitation_id = :eid';
            $sumParams = ['eid' => $exploitationId];
            if ($excludeId !== null) {
                $sumSql .= ' AND id <> :exclude_id';
                $sumParams['exclude_id'] = $excludeId;
            }

            $sum = $this->db->prepare($sumSql);
            $sum->execute($sumParams);
            $usedSurface = (float)$sum->fetchColumn();
            $newSurface = (float)$surface;

            if ($usedSurface + $newSurface > (float)$totalSurface + 0.00001) {
                $remaining = max(0, (float)$totalSurface - $usedSurface);
                $this->db->rollBack();
                flash(
                    'Surface insuffisante. Surface restante : '
                    . number_format($remaining, 2, ',', ' ') . ' m².',
                    'error'
                );
                return null;
            }

            return [
                'exploitation_id' => $exploitationId,
                'nom' => $nom,
                'culture' => $culture,
                'surface' => $newSurface,
                'perimetre' => (float)$perimetre,
                'type_sol' => $typeSol,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Create. */
    public function store(): void
    {
        $data = $this->validatePost();
        if ($data === null) {
            redirect(url('parcelles', 'create'));
        }

        try {
            $parcelle = new Parcelle(
                null,
                $data['exploitation_id'],
                $data['nom'],
                $data['culture'],
                $data['surface'],
                $data['perimetre'],
                $data['type_sol']
            );

            $stmt = $this->db->prepare(
                'INSERT INTO parcelle(exploitation_id, nom, culture, surface, perimetre, type_sol)
                 VALUES(:eid, :nom, :culture, :surface, :perimetre, :soil)'
            );
            $stmt->execute([
                'eid' => $parcelle->getExploitationId(),
                'nom' => $parcelle->getNom(),
                'culture' => $parcelle->getCulture(),
                'surface' => $parcelle->getSurface(),
                'perimetre' => $parcelle->getPerimetre(),
                'soil' => $parcelle->getTypeSol(),
            ]);

            $this->db->commit();
            flash('Parcelle créée avec succès.');
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        redirect(url('parcelles'));
    }

    /** Retourne la parcelle seulement si elle appartient à un agriculteur autorisé. */
    private function findOwned(int $id): ?array
    {
        $sql = 'SELECT p.*
                FROM parcelle p
                INNER JOIN exploitation e ON e.id = p.exploitation_id
                WHERE p.id = :id';
        $params = ['id' => $id];

        if (!isAdmin()) {
            $sql .= ' AND e.user_id = :uid';
            $params['uid'] = (int)currentUser()['id'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $row = $this->findOwned($id);
        if (!$row) {
            renderError('Parcelle introuvable ou accès refusé.', 404);
        }

        $data = ['parcelle' => $row, 'exploitations' => $this->listExploitations()];
        if (isAdmin()) {
            render('parcelles/form', $data, 'Modifier une parcelle');
        } else {
            renderFarmerView('parcelles/form', $data, 'Modifier une parcelle');
        }
    }

    /** Update. La surface de la parcelle est aussi vérifiée si l'exploitation change. */
    public function update(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if (!$this->findOwned($id)) {
            renderError('Parcelle introuvable ou accès refusé.', 404);
        }

        $data = $this->validatePost($id);
        if ($data === null) {
            redirect(url('parcelles', 'edit', ['id' => $id]));
        }

        try {
            $parcelle = new Parcelle(
                $id,
                $data['exploitation_id'],
                $data['nom'],
                $data['culture'],
                $data['surface'],
                $data['perimetre'],
                $data['type_sol']
            );

            $stmt = $this->db->prepare(
                'UPDATE parcelle
                 SET exploitation_id = :eid, nom = :nom, culture = :culture,
                     surface = :surface, perimetre = :perimetre, type_sol = :soil
                 WHERE id = :id'
            );
            $stmt->execute([
                'eid' => $parcelle->getExploitationId(),
                'nom' => $parcelle->getNom(),
                'culture' => $parcelle->getCulture(),
                'surface' => $parcelle->getSurface(),
                'perimetre' => $parcelle->getPerimetre(),
                'soil' => $parcelle->getTypeSol(),
                'id' => $id,
            ]);

            $this->db->commit();
            flash('Parcelle modifiée avec succès.');
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        redirect(url('parcelles'));
    }

    /** Delete. */
    public function delete(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if (!$this->findOwned($id)) {
            flash('Parcelle introuvable ou accès refusé.', 'error');
            redirect(url('parcelles'));
        }

        $stmt = $this->db->prepare('DELETE FROM parcelle WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('Parcelle supprimée.');
        redirect(url('parcelles'));
    }
}
