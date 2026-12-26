<?php
$action = $modeEdition ? url('categorie-modifier', ['id' => $categorie['idCategorie']]) : url('categorie-ajouter');
$galerie = ProduitController::galerie();
?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1><?php echo $modeEdition ? 'Modifier la catégorie' : 'Nouvelle catégorie'; ?></h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('categories'); ?>">Catégories</a> / <span><?php echo $modeEdition ? e($categorie['nom']) : 'Ajouter'; ?></span></nav> <!-- navigation -->
    </div>
</div>

<form method="post" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="form-layout" novalidate data-validate> <!-- formulaire envoyé en POST -->
    <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->
    <section class="card"> <!-- section « card » -->
        <?php if ($erreurs): ?><div class="alert alert-error" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

        <div class="form-group <?php echo isset($erreurs['nom']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="nom">Nom de la catégorie</label> <!-- étiquette du champ -->
            <input type="text" id="nom" name="nom" value="<?php echo e($categorie['nom']); ?>" placeholder="Ex : Fruits" data-rules="required|min:3|max:60" data-preview="nom"> <!-- champ de saisie (text) -->
            <?php echo erreurChamp('nom', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group <?php echo isset($erreurs['description']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="description">Description</label> <!-- étiquette du champ -->
            <textarea id="description" name="description" placeholder="Une phrase qui présente la catégorie" data-rules="required|min:10|max:255" data-preview="description"><?php echo e($categorie['description']); ?></textarea> <!-- zone de texte -->
            <?php echo erreurChamp('description', $erreurs) ?: '<p class="helper">Entre 10 et 255 caractères. Affichée sur la carte de la catégorie.</p>'; ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group <?php echo isset($erreurs['couleur']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="couleur">Couleur de la catégorie</label> <!-- étiquette du champ -->
            <div class="color-row"> <!-- bloc « color-row » -->
                <input type="color" id="couleur" name="couleur" value="<?php echo e($categorie['couleur']); ?>" data-rules="required|hex" data-preview="couleur"> <!-- champ de saisie (color) -->
                <code id="couleurCode"><?php echo e($categorie['couleur']); ?></code>
            </div>
            <?php echo erreurChamp('couleur', $erreurs) ?: '<p class="helper">Utilisée pour le voile de la carte et les étiquettes de ses produits.</p>'; ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group <?php echo isset($erreurs['image']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="imageFichier">Photo</label> <!-- étiquette du champ -->
            <input type="file" id="imageFichier" name="imageFichier" accept="image/jpeg,image/png,image/webp" data-rules="image"> <!-- champ de saisie (file) -->
            <?php echo erreurChamp('image', $erreurs) ?: '<p class="helper">JPG, PNG ou WEBP, 2 Mo maximum. Ou choisissez une photo ci-dessous.</p>'; ?> <!-- valeur affichée par PHP -->
            <div class="gallery-pick"> <!-- bloc « gallery-pick » -->
                <?php foreach ($galerie as $img): ?> <!-- boucle : un passage par élément de $galerie -->
                    <label title="<?php echo e($img); ?>"> <!-- étiquette du champ -->
                        <input type="radio" name="imageGalerie" value="<?php echo e($img); ?>" data-src="<?php echo IMG_URL . e($img); ?>" <?php echo $categorie['image'] === $img ? 'checked' : ''; ?>> <!-- champ de saisie (radio) -->
                        <img src="<?php echo IMG_URL . e($img); ?>" alt="<?php echo e(pathinfo($img, PATHINFO_FILENAME)); ?>" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
                    </label>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- Aperçu en direct de la carte, comme sur le site -->
    <aside class="card sticky"> <!-- colonne latérale -->
        <h2>Aperçu sur le site</h2> <!-- titre de section -->
        <div class="cat-preview" id="catPreview" style="--cat: <?php echo e($categorie['couleur']); ?>"> <!-- bloc « cat-preview » -->
            <img id="previewImg" src="<?php echo IMG_URL . e($categorie['image']); ?>" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
            <span class="count"><?php echo (int) ($categorie['nbProduits'] ?? 0); ?> produits</span> <!-- élément « count » -->
            <h3 id="previewNom"><?php echo e($categorie['nom'] ?: 'Nom de la catégorie'); ?></h3> <!-- sous-titre -->
            <p id="previewDescription"><?php echo e($categorie['description'] ?: 'La description apparaîtra ici.'); ?></p> <!-- paragraphe -->
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Ajouter la catégorie'; ?></button> <!-- bouton d'envoi -->
        <a href="<?php echo url('categories'); ?>" class="btn btn-ghost btn-block">Annuler</a> <!-- lien -->
    </aside> <!-- fin de aside -->
</form> <!-- fin de form -->
