<?php

require_once __DIR__ . '/../../FrontOffice/controllers/CategorieController.php';
require_once __DIR__ . '/../../FrontOffice/controllers/ProduitController.php';

// Gestion des produits (CRUD) dans le BackOffice
class ProduitAdminController extends Controller
{
    protected $page = 'produits';
    protected $title = 'Produits · TERRAQ Admin';

    private $produitC;
    private $categorieC;

    public function __construct()
    {
        parent::__construct();
        $this->produitC = new ProduitController();
        $this->categorieC = new CategorieController();
    }

    // Liste des produits avec filtres
    public function index()
    {
        $filtres = [
            'q'          => trim($_GET['q'] ?? ''),
            'categorie'  => (int) ($_GET['categorie'] ?? 0),
            'tri'        => $_GET['tri'] ?? 'recent',
            'visibilite' => $_GET['visibilite'] ?? '',
            'visibles'   => false,   // l'admin voit aussi les produits masqués
        ];
        $this->render('produits', [
            'produits'   => $this->produitC->listerProduits($filtres),
            'categories' => $this->categorieC->listerCategories('', false),
            'filtres'    => $filtres,
        ]);
    }

    public function ajouter()
    {
        $produit = [
            'idCategorie' => (int) ($_GET['categorie'] ?? 0), 'nom' => '', 'description' => '', 'prix' => '',
            'unite' => 'kg', 'stock' => '', 'image' => 'marche.jpg', 'origine' => '',
            'moisDebut' => 1, 'moisFin' => 12, 'bio' => 0, 'visible' => 1,
        ];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$produit, $erreurs] = $this->traiterFormulaire($produit['image']);
            if (!$erreurs) {
                $this->produitC->ajouterProduit($this->creerObjet($produit));
                $this->retour('produits', "Produit « " . $produit['nom'] . " » ajouté.");
            }
        }

        $this->title = 'Nouveau produit · TERRAQ Admin';
        $this->afficherFormulaire($produit, $erreurs, false);
    }

    public function modifier()
    {
        $id = (int) ($_GET['id'] ?? 0);
        $produit = $this->produitC->getProduit($id);
        if (!$produit) {
            $this->retour('produits', "Produit introuvable.", 'error');
        }
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$donnees, $erreurs] = $this->traiterFormulaire($produit['image']);
            $produit = array_merge($produit, $donnees);
            if (!$erreurs) {
                $this->produitC->modifierProduit($this->creerObjet($produit, $id));
                $this->retour('produits', "Produit « " . $produit['nom'] . " » modifié.");
            }
        }

        $this->title = 'Modifier un produit · TERRAQ Admin';
        $this->afficherFormulaire($produit, $erreurs, true);
    }

    public function supprimer()
    {
        $this->exigerPost('produits');
        $produit = $this->produitC->getProduit((int) ($_POST['id'] ?? 0));
        if ($produit) {
            $this->produitC->supprimerProduit($produit['idProduit']);
            $this->retour('produits', "Produit « " . $produit['nom'] . " » supprimé.", 'success', $this->filtresRetour());
        }
        $this->retour('produits', "Produit introuvable.", 'error');
    }

    // Afficher / masquer dans le catalogue
    public function visibilite()
    {
        $this->exigerPost('produits');
        $produit = $this->produitC->getProduit((int) ($_POST['id'] ?? 0));
        if (!$produit) {
            $this->retour('produits', "Produit introuvable.", 'error');
        }
        $this->produitC->basculerVisibilite($produit['idProduit']);
        $message = $produit['visible'] ? "« " . $produit['nom'] . " » est masqué du site." : "« " . $produit['nom'] . " » est visible sur le site.";
        $this->retour('produits', $message, 'success', $this->filtresRetour());
    }

    // Les filtres de la liste (recherche, catégorie...) sont renvoyés dans un champ caché "retour"
    private function filtresRetour()
    {
        parse_str($_POST['retour'] ?? '', $params);
        return array_intersect_key($params, array_flip(['q', 'categorie', 'tri', 'visibilite']));
    }

    private function afficherFormulaire($produit, $erreurs, $modeEdition)
    {
        $this->render('produit-form', [
            'produit'     => $produit,
            'erreurs'     => $erreurs,
            'modeEdition' => $modeEdition,
            'categories'  => $this->categorieC->listerCategories('', false),
            'galerie'     => ProduitController::galerie(),
        ]);
    }

    private function creerObjet($d, $id = null)
    {
        // le stock reste tel quel ici : c'est valider() qui vérifie que c'est un entier
        return new Produit($d['idCategorie'], $d['nom'], $d['description'], $d['prix'], $d['unite'], $d['stock'],
                           $d['image'], $d['origine'], $d['moisDebut'], $d['moisFin'], $d['bio'], $d['visible'], $id);
    }

    // Lit le formulaire, gère l'image et vérifie les champs. Retourne [donnees, erreurs]
    private function traiterFormulaire($imageActuelle)
    {
        $d = [
            'idCategorie' => (int) ($_POST['idCategorie'] ?? 0),
            'nom'         => trim($_POST['nom'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'prix'        => str_replace(',', '.', trim($_POST['prix'] ?? '')),
            'unite'       => $_POST['unite'] ?? '',
            'stock'       => trim($_POST['stock'] ?? ''),
            'origine'     => trim($_POST['origine'] ?? ''),
            'moisDebut'   => (int) ($_POST['moisDebut'] ?? 0),
            'moisFin'     => (int) ($_POST['moisFin'] ?? 0),
            'bio'         => isset($_POST['bio']) ? 1 : 0,
            'visible'     => isset($_POST['visible']) ? 1 : 0,
            'image'       => $imageActuelle,
        ];

        $erreurs = $this->creerObjet($d)->valider();

        // la catégorie choisie doit exister
        if (empty($erreurs['idCategorie']) && !$this->categorieC->getCategorie($d['idCategorie'])) {
            $erreurs['idCategorie'] = "Cette catégorie n'existe pas.";
        }

        [$fichier, $erreurImage] = $this->produitC->uploadImage($_FILES['imageFichier'] ?? []);
        if ($erreurImage) {
            $erreurs['image'] = $erreurImage;
        } elseif ($fichier) {
            $d['image'] = $fichier;
        } elseif (in_array($_POST['imageGalerie'] ?? '', ProduitController::galerie())) {
            $d['image'] = $_POST['imageGalerie'];
        }

        return [$d, $erreurs];
    }
}

?>
