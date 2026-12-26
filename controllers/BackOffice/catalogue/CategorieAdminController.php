<?php
// =========================================================
// CategorieAdminController : CRUD des catégories dans l'administration
// =========================================================

require_once __DIR__ . '/../../FrontOffice/catalogue/CategorieController.php'; // requêtes sur les catégories
require_once __DIR__ . '/../../FrontOffice/catalogue/ProduitController.php';   // pour l'upload d'image et la galerie

class CategorieAdminController extends ControllerCatalogue
{
    protected $page = 'categories';                                   // lien actif de la sidebar
    protected $title = 'Catégories · TERRAQ Admin';                   // titre de l'onglet

    private $categorieC;                                              // contrôleur métier des catégories

    public function __construct()
    {
        parent::__construct();                                        // vérifie d'abord la connexion admin
        $this->categorieC = new CategorieController();                // puis prépare le contrôleur métier
    }

    // ---------- READ : liste des catégories (avec recherche) ----------
    public function index()
    {
        $recherche = trim($_GET['q'] ?? '');                          // texte tapé dans la recherche
        $this->render('categories', [                                 // vue "categories"
            'categories' => $this->categorieC->listerCategories($recherche, false), // résultats
            'recherche'  => $recherche,                               // pour le réafficher dans le champ
        ]);
    }

    // ---------- CREATE : formulaire d'ajout ----------
    public function ajouter()
    {
        $categorie = ['nom' => '', 'description' => '', 'image' => 'marche.jpg', 'couleur' => '#2F5D45']; // valeurs de départ
        $erreurs = [];                                                // pas d'erreur au premier affichage

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                  // formulaire envoyé
            $this->exigerPost('categories');                          // vérifie le jeton CSRF
            [$categorie, $erreurs] = $this->traiterFormulaire(0);     // lit + vérifie les champs
            if (!$erreurs) {                                          // aucune erreur
                $c = new Categorie($categorie['nom'], $categorie['description'], $categorie['image'], $categorie['couleur']); // objet du modèle
                $this->categorieC->ajouterCategorie($c);              // INSERT en base
                $this->retour('categories', "Catégorie « " . $categorie['nom'] . " » ajoutée."); // retour à la liste
            }
        }

        $this->title = 'Nouvelle catégorie · TERRAQ Admin';           // titre spécifique
        $this->render('categorie-form', ['categorie' => $categorie, 'erreurs' => $erreurs, 'modeEdition' => false]); // affiche le formulaire
    }

    // ---------- UPDATE : formulaire de modification ----------
    public function modifier()
    {
        $id = (int) ($_GET['id'] ?? 0);                               // id dans l'adresse (?id=3)
        $categorie = $this->categorieC->getCategorie($id);            // on relit la catégorie en base
        if (!$categorie) {                                            // elle n'existe pas
            $this->retour('categories', "Catégorie introuvable.", 'error');  // retour vers une autre page avec un message
        }
        $erreurs = [];                                                // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                  // formulaire envoyé
            $this->exigerPost('categories');                          // jeton CSRF
            [$donnees, $erreurs] = $this->traiterFormulaire($id, $categorie['image']); // lit + vérifie
            $categorie = array_merge($categorie, $donnees);           // on garde les nouvelles valeurs (même en cas d'erreur)
            if (!$erreurs) {                                          // tout est bon
                $c = new Categorie($categorie['nom'], $categorie['description'], $categorie['image'], $categorie['couleur'], $id); // objet avec l'id
                $this->categorieC->modifierCategorie($c);             // UPDATE en base
                $this->retour('categories', "Catégorie « " . $categorie['nom'] . " » modifiée.");  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Modifier une catégorie · TERRAQ Admin';       // titre spécifique
        $this->render('categorie-form', ['categorie' => $categorie, 'erreurs' => $erreurs, 'modeEdition' => true]); // même formulaire, en mode édition
    }

    // ---------- DELETE ----------
    public function supprimer()
    {
        $this->exigerPost('categories');                              // POST + CSRF obligatoires
        [$ok, $message] = $this->categorieC->supprimerCategorie((int) ($_POST['id'] ?? 0)); // règle : refus si elle contient des produits
        $this->retour('categories', $message, $ok ? 'success' : 'error'); // message vert ou rouge
    }

    // Lit le formulaire, gère l'image et vérifie les champs. Renvoie [donnees, erreurs]
    private function traiterFormulaire($id, $imageActuelle = 'marche.jpg')
    {
        $donnees = [
            'nom'         => trim($_POST['nom'] ?? ''),               // nom saisi
            'description' => trim($_POST['description'] ?? ''),       // description saisie
            'couleur'     => $_POST['couleur'] ?? '',                 // couleur choisie
            'image'       => $imageActuelle,                          // image actuelle par défaut
        ];

        $c = new Categorie($donnees['nom'], $donnees['description'], $donnees['image'], $donnees['couleur']); // objet temporaire
        $erreurs = $this->categorieC->validerCategorie($c);           // contrôle de saisie PHP

        if (empty($erreurs['nom']) && $this->categorieC->nomExiste($donnees['nom'], $id)) { // règle : nom unique
            $erreurs['nom'] = "Une catégorie porte déjà ce nom.";  // message d'erreur du champ « nom »
        }

        $produitC = new ProduitController();                          // il sait gérer l'upload d'image
        [$fichier, $erreurImage] = $produitC->uploadImage($_FILES['imageFichier'] ?? []); // fichier envoyé ?
        if ($erreurImage) {                                           // mauvais fichier
            $erreurs['image'] = $erreurImage;  // message d'erreur du champ « image »
        } elseif ($fichier) {                                         // nouvelle image envoyée
            $donnees['image'] = $fichier;
        } elseif (in_array($_POST['imageGalerie'] ?? '', ProduitController::galerie(), true)) { // sinon image choisie dans la galerie
            $donnees['image'] = $_POST['imageGalerie'];
        }

        return [$donnees, $erreurs];                                  // les données + les erreurs
    }
}

?>
