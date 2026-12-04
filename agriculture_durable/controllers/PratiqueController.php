<?php
/** CRUD des pratiques durables (Front Office + Back Office) */
class PratiqueController extends Controller
{
    private Pratique $model;
    private Exploitation $expl;

    public function __construct(string $area)
    {
        parent::__construct($area);
        $this->model = new Pratique();
        $this->expl  = new Exploitation();
    }

    public function index(): void
    {
        // Tri : « colonne » + « dir » (Back Office) ou « colonne-dir » (liste déroulante du Front)
        $sort = $_GET['sort'] ?? 'date';
        $dir  = strtolower($_GET['dir'] ?? 'desc');
        if (strpos($sort, '-') !== false) { [$sort, $dir] = explode('-', $sort, 2); }

        $filters = [
            'q'            => trim($_GET['q'] ?? ''),
            'categorie'    => $_GET['categorie'] ?? '',
            'statut'       => $_GET['statut'] ?? '',
            'exploitation' => (int)($_GET['exploitation'] ?? 0),
            'sort'         => $sort,
            'dir'          => strtolower($dir) === 'asc' ? 'asc' : 'desc',
        ];
        $data = [
            'pageTitle' => 'Pratiques durables', 'active' => 'pratique',
            'filters' => $filters, 'pratiques' => $this->model->search($filters),
            'stats' => $this->model->stats(), 'exploitations' => $this->expl->all(),
        ];
        // Requête AJAX : on ne renvoie que le tableau (recherche/filtre/tri sans rechargement)
        if (isset($_GET['ajax'])) { $this->render($this->area === 'front' ? 'pratiques/_cards' : 'pratiques/_table', $data, false); return; }
        $this->render('pratiques/index', $data);
    }

    public function show(): void
    {
        $p = $this->model->find($this->id());
        if (!$p) { $this->notFound(); }
        $this->render('pratiques/show', ['pageTitle' => "Détails de l'action", 'active' => 'pratique', 'pratique' => $p]);
    }

    public function create(): void
    {
        $this->form('create', ['statut' => 'Planifiée'], []);
    }

    public function store(): void
    {
        $this->requirePost(url($this->area, 'pratique'));
        $data = $this->model->sanitize($_POST);
        $errors = $this->model->validate($data, $this->expl);
        if ($errors) { $this->form('create', $data, $errors); return; }
        $this->model->create(PratiqueEntite::fromArray($data)); // POO : on passe un objet au modèle
        $this->flash('success', 'Action durable ajoutée avec succès.');
        $this->redirect(url($this->area, 'pratique'));
    }

    public function edit(): void
    {
        $p = $this->model->find($this->id());
        if (!$p) { $this->notFound(); }
        $this->form('edit', $p, []);
    }

    public function update(): void
    {
        $this->requirePost(url($this->area, 'pratique'));
        $id = $this->id();
        if (!$this->model->find($id)) { $this->notFound(); }
        $data = $this->model->sanitize($_POST);
        $errors = $this->model->validate($data, $this->expl);
        if ($errors) { $this->form('edit', $data + ['id' => $id], $errors); return; }
        $this->model->update(PratiqueEntite::fromArray($data + ['id' => $id]));
        $this->flash('success', 'Action durable modifiée avec succès.');
        $this->redirect(url($this->area, 'pratique'));
    }

    public function delete(): void
    {
        $this->requirePost(url($this->area, 'pratique'));
        $this->model->delete($this->id());
        $this->flash('success', 'Action durable supprimée.');
        $this->redirect(url($this->area, 'pratique'));
    }

    private function form(string $mode, array $pratique, array $errors): void
    {
        $this->render('pratiques/form', [
            'pageTitle' => $mode === 'edit' ? "Modifier l'action" : 'Ajouter une action', 'active' => 'pratique',
            'mode' => $mode, 'pratique' => $pratique, 'errors' => $errors, 'exploitations' => $this->expl->all(),
        ]);
    }

    private function notFound(): void
    {
        $this->flash('error', 'Action introuvable.');
        $this->redirect(url($this->area, 'pratique'));
    }
}
