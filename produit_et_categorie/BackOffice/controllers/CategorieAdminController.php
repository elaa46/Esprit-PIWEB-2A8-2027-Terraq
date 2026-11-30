<?php

require_once __DIR__ . '/../../FrontOffice/controllers/CategorieController.php';
require_once __DIR__ . '/../../FrontOffice/controllers/ProduitController.php';

// Gestion des catégories (CRUD) dans le BackOffice
class CategorieAdminController extends Controller
{
    protected $page = 'categories';
    protected $title = 'Catégories · TERRAQ Admin';

    private $categorieC;

    public function __construct()
    {
        parent::__construct();
        $this->categorieC = new CategorieController();
    }

    // Liste des catégories
    public function index()
    {
        $recherche = trim($_GET['q'] ?? '');
        $this->render('categories', [
            'categories' => $this->categorieC->listerCategories($recherche, false),
            'recherche'  => $recherche,
        ]);
    }

    // Formulaire d'ajout
    public function ajouter()
    {
        $categorie = ['nom' => '', 'description' => '', 'image' => 'marche.jpg', 'couleur' => '#15803D'];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$categorie, $erreurs] = $this->traiterFormulaire(0);
            if (!$erreurs) {
                $c = new Categorie($categorie['nom'], $categorie['description'], $categorie['image'], $categorie['couleur']);
                $this->categorieC->ajouterCategorie($c);
                $this->retour('categories', "Catégorie « " . $categorie['nom'] . " » ajoutée.");
            }
        }

        $this->title = 'Nouvelle catégorie · TERRAQ Admin';
        $this->render('categorie-form', ['categorie' => $categorie, 'erreurs' => $erreurs, 'modeEdition' => false]);
    }

    // Formulaire de modification
    public function modifier()
    {
        $id = (int) ($_GET['id'] ?? 0);
        $categorie = $this->categorieC->getCategorie($id);
        if (!$categorie) {
            $this->retour('categories', "Catégorie introuvable.", 'error');
        }
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$donnees, $erreurs] = $this->traiterFormulaire($id, $categorie['image']);
            $categorie = array_merge($categorie, $donnees);
            if (!$erreurs) {
                $c = new Categorie($categorie['nom'], $categorie['description'], $categorie['image'], $categorie['couleur'], $id);
                $this->categorieC->modifierCategorie($c);
                $this->retour('categories', "Catégorie « " . $categorie['nom'] . " » modifiée.");
            }
        }

        $this->title = 'Modifier une catégorie · TERRAQ Admin';
        $this->render('categorie-form', ['categorie' => $categorie, 'erreurs' => $erreurs, 'modeEdition' => true]);
    }

    public function supprimer()
    {
        $this->exigerPost('categories');
        [$ok, $message] = $this->categorieC->supprimerCategorie((int) ($_POST['id'] ?? 0));
        $this->retour('categories', $message, $ok ? 'success' : 'error');
    }

    // Lit le formulaire, gère l'image et vérifie les champs. Retourne [donnees, erreurs]
    private function traiterFormulaire($id, $imageActuelle = 'marche.jpg')
    {
        $donnees = [
            'nom'         => trim($_POST['nom'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'couleur'     => $_POST['couleur'] ?? '',
            'image'       => $imageActuelle,
        ];

        $c = new Categorie($donnees['nom'], $donnees['description'], $donnees['image'], $donnees['couleur']);
        $erreurs = $c->valider();

        if (empty($erreurs['nom']) && $this->categorieC->nomExiste($donnees['nom'], $id)) {
            $erreurs['nom'] = "Une catégorie porte déjà ce nom.";
        }

        // image : fichier envoyé, sinon image choisie dans la galerie
        [$fichier, $erreurImage] = (new ProduitController())->uploadImage($_FILES['imageFichier'] ?? []);
        if ($erreurImage) {
            $erreurs['image'] = $erreurImage;
        } elseif ($fichier) {
            $donnees['image'] = $fichier;
        } elseif (in_array($_POST['imageGalerie'] ?? '', ProduitController::galerie())) {
            $donnees['image'] = $_POST['imageGalerie'];
        }

        return [$donnees, $erreurs];
    }
}

?>
