<?php
// =========================================================
// ProduitAdminController : CRUD des produits dans l'administration
// =========================================================

require_once __DIR__ . '/../../FrontOffice/catalogue/CategorieController.php'; // pour la liste des catégories (jointure)
require_once __DIR__ . '/../../FrontOffice/catalogue/ProduitController.php';   // requêtes sur les produits

class ProduitAdminController extends ControllerCatalogue
{
    protected $page = 'produits';                                     // lien actif de la sidebar
    protected $title = 'Produits · TERRAQ Admin';                     // titre de l'onglet

    private $produitC;                                                // logique des produits
    private $categorieC;                                              // logique des catégories

    public function __construct()
    {
        parent::__construct();                                        // contrôle d'accès admin
        $this->produitC = new ProduitController();                    // on prépare les deux contrôleurs métier
        $this->categorieC = new CategorieController();  // on prépare le contrôleur CategorieController
    }

    // ---------- READ : liste avec filtres ----------
    public function index()
    {
        $filtres = [
            'q'          => trim($_GET['q'] ?? ''),                   // recherche texte
            'categorie'  => (int) ($_GET['categorie'] ?? 0),          // filtre catégorie
            'tri'        => $_GET['tri'] ?? 'recent',                 // ordre
            'visibilite' => $_GET['visibilite'] ?? '',                // seulement les masqués ?
            'visibles'   => false,                                    // l'admin voit aussi les produits masqués
        ];
        $this->render('produits', [                                   // vue "produits"
            'produits'   => $this->produitC->listerProduits($filtres), // résultats
            'categories' => $this->categorieC->listerCategories('', false), // pour la liste déroulante du filtre
            'filtres'    => $filtres,                                 // pour réafficher les filtres choisis
        ]);
    }

    // ---------- CREATE ----------
    public function ajouter()
    {
        $produit = [                                                  // valeurs de départ du formulaire
            'idCategorie' => (int) ($_GET['categorie'] ?? 0), 'nom' => '', 'description' => '', 'prix' => '',
            'unite' => 'kg', 'stock' => '', 'image' => 'marche.jpg', 'origine' => '',
            'moisDebut' => 1, 'moisFin' => 12, 'bio' => 0, 'visible' => 1,
        ];
        $erreurs = [];                                                // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                  // formulaire envoyé
            $this->exigerPost('produits');                            // jeton CSRF
            [$produit, $erreurs] = $this->traiterFormulaire($produit['image']); // lit + vérifie
            if (!$erreurs) {                                          // tout est bon
                $this->produitC->ajouterProduit($this->creerObjet($produit)); // INSERT
                $this->retour('produits', "Produit « " . $produit['nom'] . " » ajouté.");  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Nouveau produit · TERRAQ Admin';              // titre spécifique
        $this->afficherFormulaire($produit, $erreurs, false);         // affiche le formulaire vide (ou avec les erreurs)
    }

    // ---------- UPDATE ----------
    public function modifier()
    {
        $id = (int) ($_GET['id'] ?? 0);                               // id du produit
        $produit = $this->produitC->getProduit($id);                  // lecture en base
        if (!$produit) {                                              // introuvable
            $this->retour('produits', "Produit introuvable.", 'error');  // retour vers une autre page avec un message
        }
        $erreurs = [];                                                // pas d'erreur au départ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                  // formulaire envoyé
            $this->exigerPost('produits');                            // jeton CSRF
            [$donnees, $erreurs] = $this->traiterFormulaire($produit['image']); // lit + vérifie
            $produit = array_merge($produit, $donnees);               // on garde ce qui a été saisi
            if (!$erreurs) {                                          // tout est bon
                $this->produitC->modifierProduit($this->creerObjet($produit, $id)); // UPDATE
                $this->retour('produits', "Produit « " . $produit['nom'] . " » modifié.");  // retour vers une autre page avec un message
            }
        }

        $this->title = 'Modifier un produit · TERRAQ Admin';          // titre spécifique
        $this->afficherFormulaire($produit, $erreurs, true);          // même formulaire, mode édition
    }

    // ---------- DELETE ----------
    public function supprimer()
    {
        $this->exigerPost('produits');                                // POST + CSRF obligatoires
        $produit = $this->produitC->getProduit((int) ($_POST['id'] ?? 0)); // on relit le produit
        if ($produit) {                                               // il existe
            $this->produitC->supprimerProduit($produit['idProduit']); // DELETE
            $this->retour('produits', "Produit « " . $produit['nom'] . " » supprimé.", 'success', $this->filtresRetour()); // on garde les filtres
        }
        $this->retour('produits', "Produit introuvable.", 'error');   // id inconnu
    }

    // ---------- Afficher / masquer dans le catalogue ----------
    public function visibilite()
    {
        $this->exigerPost('produits');                                // POST + CSRF
        $produit = $this->produitC->getProduit((int) ($_POST['id'] ?? 0)); // on relit le produit
        if (!$produit) {  // rien trouvé ?
            $this->retour('produits', "Produit introuvable.", 'error');  // retour vers une autre page avec un message
        }
        $this->produitC->basculerVisibilite($produit['idProduit']);   // 1 <-> 0
        $message = $produit['visible'] ? "« " . $produit['nom'] . " » est masqué du site." : "« " . $produit['nom'] . " » est visible sur le site.";
        $this->retour('produits', $message, 'success', $this->filtresRetour()); // retour à la liste filtrée
    }

    // Les filtres de la liste (recherche, catégorie...) reviennent dans un champ caché "retour"
    private function filtresRetour()
    {
        parse_str($_POST['retour'] ?? '', $params);                   // "q=miel&tri=nom" -> tableau
        return array_intersect_key($params, array_flip(['q', 'categorie', 'tri', 'visibilite'])); // on ne garde que les filtres connus
    }

    // Affiche le formulaire produit (ajout ou modification)
    private function afficherFormulaire($produit, $erreurs, $modeEdition)
    {
        $this->render('produit-form', [
            'produit'     => $produit,                                // valeurs des champs
            'erreurs'     => $erreurs,                                // messages sous les champs
            'modeEdition' => $modeEdition,                            // ajout ou modification ?
            'categories'  => $this->categorieC->listerCategories('', false), // liste déroulante des catégories (jointure)
            'galerie'     => ProduitController::galerie(),            // images déjà disponibles
            'unites'      => ProduitController::unites(),             // unités de vente
        ]);
    }

    // Construit un objet Produit à partir du tableau du formulaire
    private function creerObjet($d, $id = null)
    {
        return new Produit($d['idCategorie'], $d['nom'], $d['description'], $d['prix'], $d['unite'], $d['stock'],
                           $d['image'], $d['origine'], $d['moisDebut'], $d['moisFin'], $d['bio'], $d['visible'], $id); // tous les champs, dans l'ordre du constructeur
    }

    // Lit le formulaire, gère l'image et vérifie les champs. Renvoie [donnees, erreurs]
    private function traiterFormulaire($imageActuelle)
    {
        $d = [
            'idCategorie' => (int) ($_POST['idCategorie'] ?? 0),      // catégorie choisie
            'nom'         => trim($_POST['nom'] ?? ''),               // nom
            'description' => trim($_POST['description'] ?? ''),       // description
            'prix'        => str_replace(',', '.', trim($_POST['prix'] ?? '')), // on accepte 2,50 comme 2.50
            'unite'       => $_POST['unite'] ?? '',                   // unité
            'stock'       => trim($_POST['stock'] ?? ''),             // stock (vérifié plus loin)
            'origine'     => trim($_POST['origine'] ?? ''),           // région
            'moisDebut'   => (int) ($_POST['moisDebut'] ?? 0),        // début de saison
            'moisFin'     => (int) ($_POST['moisFin'] ?? 0),          // fin de saison
            'bio'         => isset($_POST['bio']) ? 1 : 0,            // case cochée = 1
            'visible'     => isset($_POST['visible']) ? 1 : 0,        // case cochée = 1
            'image'       => $imageActuelle,                          // image actuelle par défaut
        ];

        $erreurs = $this->produitC->validerProduit($this->creerObjet($d)); // contrôle de saisie PHP

        if (empty($erreurs['idCategorie']) && !$this->categorieC->getCategorie($d['idCategorie'])) { // la catégorie doit exister (clé étrangère)
            $erreurs['idCategorie'] = "Cette catégorie n'existe pas.";  // message d'erreur du champ « idCategorie »
        }

        [$fichier, $erreurImage] = $this->produitC->uploadImage($_FILES['imageFichier'] ?? []); // image envoyée ?
        if ($erreurImage) {                                           // fichier refusé
            $erreurs['image'] = $erreurImage;  // message d'erreur du champ « image »
        } elseif ($fichier) {                                         // nouvelle image
            $d['image'] = $fichier;
        } elseif (in_array($_POST['imageGalerie'] ?? '', ProduitController::galerie(), true)) { // image de la galerie
            $d['image'] = $_POST['imageGalerie'];
        }

        return [$d, $erreurs];                                        // données + erreurs
    }
}

?>
