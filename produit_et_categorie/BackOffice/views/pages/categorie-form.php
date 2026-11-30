<?php
$action = $modeEdition ? url('categorie-modifier', ['id' => $categorie['idCategorie']]) : url('categorie-ajouter');
$galerie = ProduitController::galerie();
?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper">
    <div>
        <h1><?php echo $modeEdition ? 'Modifier la catégorie' : 'Nouvelle catégorie'; ?></h1>
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('categories'); ?>">Catégories</a> / <span><?php echo $modeEdition ? e($categorie['nom']) : 'Ajouter'; ?></span></nav>
    </div>
</div>

<form method="post" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="form-layout" novalidate data-validate>
    <section class="card">
        <?php if ($erreurs): ?><div class="alert alert-error" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?>

        <div class="form-group <?php echo isset($erreurs['nom']) ? 'has-error' : ''; ?>">
            <label for="nom">Nom de la catégorie</label>
            <input type="text" id="nom" name="nom" value="<?php echo e($categorie['nom']); ?>" placeholder="Ex : Fruits" data-rules="required|min:3|max:60" data-preview="nom">
            <?php echo erreurChamp('nom', $erreurs); ?>
        </div>

        <div class="form-group <?php echo isset($erreurs['description']) ? 'has-error' : ''; ?>">
            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Une phrase qui présente la catégorie" data-rules="required|min:10|max:255" data-preview="description"><?php echo e($categorie['description']); ?></textarea>
            <?php echo erreurChamp('description', $erreurs) ?: '<p class="helper">Entre 10 et 255 caractères. Affichée sur la carte de la catégorie.</p>'; ?>
        </div>

        <div class="form-group <?php echo isset($erreurs['couleur']) ? 'has-error' : ''; ?>">
            <label for="couleur">Couleur de la catégorie</label>
            <div class="color-row">
                <input type="color" id="couleur" name="couleur" value="<?php echo e($categorie['couleur']); ?>" data-rules="required|hex" data-preview="couleur">
                <code id="couleurCode"><?php echo e($categorie['couleur']); ?></code>
            </div>
            <?php echo erreurChamp('couleur', $erreurs) ?: '<p class="helper">Utilisée pour le voile de la carte et les étiquettes de ses produits.</p>'; ?>
        </div>

        <div class="form-group <?php echo isset($erreurs['image']) ? 'has-error' : ''; ?>">
            <label for="imageFichier">Photo</label>
            <input type="file" id="imageFichier" name="imageFichier" accept="image/jpeg,image/png,image/webp" data-rules="image">
            <?php echo erreurChamp('image', $erreurs) ?: '<p class="helper">JPG, PNG ou WEBP, 2 Mo maximum. Ou choisissez une photo ci-dessous.</p>'; ?>
            <div class="gallery-pick">
                <?php foreach ($galerie as $img): ?>
                    <label title="<?php echo e($img); ?>">
                        <input type="radio" name="imageGalerie" value="<?php echo e($img); ?>" data-src="<?php echo IMG_URL . e($img); ?>" <?php echo $categorie['image'] === $img ? 'checked' : ''; ?>>
                        <img src="<?php echo IMG_URL . e($img); ?>" alt="<?php echo e(pathinfo($img, PATHINFO_FILENAME)); ?>" loading="lazy">
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Aperçu en direct de la carte, comme sur le site -->
    <aside class="card sticky">
        <h2>Aperçu sur le site</h2>
        <div class="cat-preview" id="catPreview" style="--cat: <?php echo e($categorie['couleur']); ?>">
            <img id="previewImg" src="<?php echo IMG_URL . e($categorie['image']); ?>" alt="">
            <span class="count"><?php echo (int) ($categorie['nbProduits'] ?? 0); ?> produits</span>
            <h3 id="previewNom"><?php echo e($categorie['nom'] ?: 'Nom de la catégorie'); ?></h3>
            <p id="previewDescription"><?php echo e($categorie['description'] ?: 'La description apparaîtra ici.'); ?></p>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Ajouter la catégorie'; ?></button>
        <a href="<?php echo url('categories'); ?>" class="btn btn-ghost btn-block">Annuler</a>
    </aside>
</form>
