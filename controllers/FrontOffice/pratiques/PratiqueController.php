<?php
/** CRUD des pratiques durables (Front Office + Back Office) */
class PratiqueController extends ControllerPratiques
{
    private Pratique $model;
    private ExploitationDurable $expl;

    public function __construct(string $area)
    {
        parent::__construct($area);
        $this->model = new Pratique();
        $this->expl  = new ExploitationDurable();
    }

    public function index(): void
    {
        // Tri : « colonne » + « dir » (Back Office) ou « colonne-dir » (liste déroulante du Front)
        $sort = input_string($_GET, 'sort', 'date');
        $dir  = strtolower(input_string($_GET, 'dir', 'desc'));
        if (strpos($sort, '-') !== false) { [$sort, $dir] = explode('-', $sort, 2); }

        $filters = [
            'q'            => trim(input_string($_GET, 'q')),
            'categorie'    => input_string($_GET, 'categorie'),
            'statut'       => input_string($_GET, 'statut'),
            'exploitation' => input_id($_GET, 'exploitation'),
            'sort'         => $sort,
            'dir'          => strtolower($dir) === 'asc' ? 'asc' : 'desc',
            'page'         => min(10000, input_id($_GET, 'page') ?: 1),
        ];
        $results = $this->model->search($filters);
        $data = [
            'pageTitle' => 'Pratiques durables', 'active' => 'pratique',
            'filters' => $filters, 'pratiques' => array_slice($results, 0, LIST_PAGE_SIZE),
            'stats' => $this->model->stats(), 'exploitations' => $this->expl->all(),
            'hasNext' => count($results) > LIST_PAGE_SIZE,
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
        $data = ['statut' => 'Planifiée'];
        $farm = input_id($_GET, 'exploitation');
        if ($farm && $this->expl->exists($farm)) {
            $data['exploitation_id'] = $farm;
            $suggestion = Recommandation::practice(input_string($_GET, 'recommendation'));
            if ($suggestion) {
                $data += ['titre' => $suggestion['titre'], 'categorie' => $suggestion['categorie'],
                          'description' => $suggestion['description']];
            }
        }
        $this->form('create', $data, []);
    }

    public function store(): void
    {
        $this->requirePost(url($this->area, 'pratique'));
        $data = $this->model->sanitize($_POST);
        $errors = $this->model->validate($data, $this->expl);
        if ($errors) { $this->form('create', $data, $errors); return; }
        if (!$this->model->create(PratiqueEntite::fromArray($data))) {
            $this->form('create', $data, ['exploitation_id' => 'Exploitation indisponible.']);
            return;
        }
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
        if (!$this->model->delete($this->id())) { $this->notFound(); }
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
