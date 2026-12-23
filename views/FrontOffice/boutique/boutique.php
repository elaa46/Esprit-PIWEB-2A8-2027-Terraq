<?php
require_once __DIR__ . '/../../../config/boutique.php';  // on charge le fichier config.php
require_once __DIR__ . '/includes/icons.php';  // on inclut le bloc commun « icons »
require_once __DIR__ . '/../../../controllers/FrontOffice/boutique/ProduitBoutiqueController.php';  // on charge le contrôleur ProduitBoutiqueController

$produitC = new ProduitBoutiqueController();  // nouvel objet ProduitBoutiqueController

// filtres reçus dans l'URL
$recherche = trim($_GET['q'] ?? '');  // valeur lue dans l'adresse (?...=)
$tri = $_GET['tri'] ?? 'recent';  // valeur lue dans l'adresse (?...=)
$bio = isset($_GET['bio']);  // valeur lue dans l'adresse (?...=)
$categorie = $_GET['cat'] ?? '';  // catégorie choisie (vérifiée dans le contrôleur)

$prixMax = trim($_GET['prix'] ?? '');                                 // prix maximum, en dinars
if (!is_numeric($prixMax) || $prixMax <= 0) {                         // vide ou faux : pas de filtre
    $prixMax = '';
}

$produits = $produitC->listerOffres($recherche, $tri, $bio, $categorie, $prixMax);

// Les filtres déjà choisis, pour que les boutons de catégorie les gardent dans leur adresse
$filtres = '&q=' . urlencode($recherche) . '&tri=' . urlencode($tri) . '&prix=' . urlencode($prixMax);
if ($bio) {
    $filtres .= '&bio=1';
}

$pageTitle = "Boutique";  // titre de l'onglet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once "includes/head.php"; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once "includes/navbar.php"; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <div class="page-head fade-in"> <!-- bloc « page-head » -->
        <span class="eyebrow"><?php echo icon('store', 16); ?> Boutique</span> <!-- élément « eyebrow » -->
        <h1>Offres disponibles</h1> <!-- titre principal -->
        <p>Des produits frais publiés directement par les agriculteurs de la plateforme.</p> <!-- paragraphe -->
    </div>

    <form id="filtres" class="filters fade-in delai-1" method="get" action="boutique.php" role="search"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
        <div class="search-box"> <!-- bloc « search-box » -->
            <?php echo icon('search', 18); ?> <!-- valeur affichée par PHP -->
            <label for="q" class="sr-only">Rechercher</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" placeholder="Rechercher un produit, une ferme..." value="<?php echo e($recherche); ?>"> <!-- champ de recherche -->
        </div>
        <label for="tri" class="sr-only">Trier par</label> <!-- étiquette du champ -->
        <select name="tri" id="tri" data-autosubmit-change> <!-- liste déroulante -->
            <option value="recent" <?php echo $tri === 'recent' ? 'selected' : ''; ?>>Plus récents</option> <!-- choix de la liste -->
            <option value="prix-asc" <?php echo $tri === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option> <!-- choix de la liste -->
            <option value="prix-desc" <?php echo $tri === 'prix-desc' ? 'selected' : ''; ?>>Prix décroissant</option> <!-- choix de la liste -->
            <option value="nom" <?php echo $tri === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option> <!-- choix de la liste -->
        </select>
        <label for="prix" class="sr-only">Prix maximum en dinars</label>
        <input type="number" id="prix" name="prix" class="prix-max" min="1" step="1" placeholder="Prix max (DT)" value="<?php echo e($prixMax); ?>" data-autosubmit-change>
        <label class="checkbox"> <!-- étiquette du champ -->
            <input type="checkbox" name="bio" value="1" <?php echo $bio ? 'checked' : ''; ?> data-autosubmit-change> Bio uniquement
        </label>
        <button type="submit" class="btn btn-primary"><?php echo icon('filter', 18); ?> Filtrer</button> <!-- bouton d'envoi -->
    </form> <!-- fin de form -->

    <nav class="cat-chips" aria-label="Catégories"> <!-- un clic = un filtre ; le filtre actif est surligné -->
        <a href="boutique.php?cat=<?php echo e($filtres); ?>" <?php echo $categorie === '' ? 'aria-current="page"' : ''; ?>>Tout</a>
        <?php foreach (ProduitBoutiqueController::categories() as $c): ?>
            <a href="boutique.php?cat=<?php echo urlencode($c) . e($filtres); ?>" <?php echo $categorie === $c ? 'aria-current="page"' : ''; ?>><?php echo e($c); ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($categorie !== ''): ?><input type="hidden" form="filtres" name="cat" value="<?php echo e($categorie); ?>"><?php endif; ?> <!-- la recherche garde la catégorie choisie -->

    <p class="result-count" aria-live="polite"> <!-- paragraphe -->
        <?php echo count($produits); ?> offre(s) trouvée(s)
        <?php if ($recherche): ?> pour « <?php echo e($recherche); ?> »<?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    </p>

    <?php if ($produits): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="grid-produits"> <!-- bloc « grid-produits » -->
            <?php foreach ($produits as $i => $p) { include "includes/carte-produit.php"; } ?> <!-- boucle : un passage par élément de $produits -->
        </div>
    <?php else: ?> <!-- sinon -->
        <div class="empty fade-in"> <!-- bloc « empty » -->
            <span class="ic"><?php echo icon('search', 34); ?></span> <!-- élément « ic » -->
            <h3>Aucune offre ne correspond</h3> <!-- sous-titre -->
            <p>Essayez un autre mot-clé ou retirez quelques filtres.</p> <!-- paragraphe -->
            <a href="boutique.php" class="btn btn-primary">Réinitialiser les filtres</a> <!-- lien en forme de bouton -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once "includes/footer.php"; ?> <!-- bloc commun « footer » -->

<?php require_once "includes/scripts.php"; ?> <!-- bloc commun « scripts » -->

</body>

</html>
