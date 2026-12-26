<?php
// =========================================================
// api.php : petite API JSON du catalogue, en LECTURE SEULE
// Elle permet à un autre module (la boutique) de lire des infos du catalogue
// sans inclure nos classes (chaque module a sa propre classe config).
//
//   GET api.php?action=produit&nom=Poires  -> { categorie, couleur, origine, bio, moisDebut, moisFin, deSaison, fiche }  ou  null
//   GET api.php?action=categories          -> [ { id, nom, couleur, nbProduits }, ... ]
//
// Erreurs : 405 si ce n'est pas un GET, 400 si l'action ou le paramètre est mauvais.
// =========================================================
require_once __DIR__ . '/../../../config/catalogue.php';                                 // connexion PDO de CE module + en-têtes de sécurité
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/ProduitController.php';   // chercherParNom(), estDeSaison()
require_once __DIR__ . '/../../../controllers/FrontOffice/catalogue/CategorieController.php'; // listerCategories()

header('Content-Type: application/json; charset=utf-8');              // la réponse est du JSON
header('Cache-Control: no-store');                                    // toujours des données à jour

// Envoie une réponse JSON avec un code HTTP, puis arrête le script
function repondre($donnees, $code = 200)
{
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);               // les accents restent lisibles (é, è...)
    exit;
}

// 1. Lecture seule : seulement la méthode GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    repondre(['erreur' => 'Méthode non autorisée : utilisez GET.'], 405);
}

$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : ''; // ce que l'on demande (texte uniquement)

try {
    switch ($action) {

        // 2. Un produit, à partir de son nom
        case 'produit':
            $nom = $_GET['nom'] ?? '';
            $nom = is_string($nom) ? trim($nom) : '';                 // ?nom[]=... (un tableau) est refusé
            if ($nom === '' || mb_strlen($nom) > 100) {                // même longueur maximale que la colonne produit.nom
                repondre(['erreur' => 'Paramètre « nom » manquant ou trop long (100 caractères maximum).'], 400);
            }
            $p = (new ProduitController())->chercherParNom($nom);     // requête préparée, produits visibles seulement
            if (!$p) {
                repondre(null);                                       // produit inconnu du catalogue : null (ce n'est pas une erreur)
            }
            repondre([
                'categorie' => $p['nomCategorie'],
                'couleur'   => $p['couleur'],
                'origine'   => $p['origine'],
                'bio'       => (bool) $p['bio'],
                'moisDebut' => (int) $p['moisDebut'],
                'moisFin'   => (int) $p['moisFin'],
                'deSaison'  => ProduitController::estDeSaison((int) $p['moisDebut'], (int) $p['moisFin'], (int) date('n')), // règle métier du catalogue
                'fiche'     => FO_URL . 'produit.php?id=' . (int) $p['idProduit'], // adresse de la fiche (lien « Voir la fiche »)
            ]);

        // 3. Les catégories avec leur nombre de produits visibles
        case 'categories':
            $liste = [];
            foreach ((new CategorieController())->listerCategories('', true) as $c) {
                $liste[] = [                                          // seulement les champs utiles
                    'id'         => (int) $c['idCategorie'],
                    'nom'        => $c['nom'],
                    'couleur'    => $c['couleur'],
                    'nbProduits' => (int) $c['nbProduits'],
                ];
            }
            repondre($liste);

        // 4. Action inconnue
        default:
            repondre(['erreur' => 'Action inconnue. Actions possibles : produit, categories.'], 400);
    }
} catch (Exception $e) {
    repondre(['erreur' => 'Erreur interne du catalogue.'], 500);      // aucun détail technique n'est envoyé
}
