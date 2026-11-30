<?php
$action = $modeEdition ? url('produit-modifier', ['id' => $produit['idProduit']]) : url('produit-ajouter');
$regions = ['Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Bizerte', 'Béja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse',
            'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid', 'Gabès', 'Médenine', 'Tozeur', 'Gafsa', 'Kébili'];
$couleurCat = '#15803D';
foreach ($categories as $c) {
    if ($c['idCategorie'] == $produit['idCategorie']) $couleurCat = $c['couleur'];
}
?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper">
    <div>
        <h1><?php echo $modeEdition ? 'Modifier le produit' : 'Nouveau produit'; ?></h1>
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('produits'); ?>">Produits</a> / <span><?php echo $modeEdition ? e($produit['nom']) : 'Ajouter'; ?></span></nav>
    </div>
</div>

<?php if (!$categories): ?>
    <section class="card">
        <p>Il faut d'abord créer au moins une catégorie.</p>
        <a href="<?php echo url('categorie-ajouter'); ?>" class="btn btn-primary">Créer une catégorie</a>
    </section>
<?php else: ?>
<form method="post" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="form-layout" novalidate data-validate>
    <section class="card">
        <?php if ($erreurs): ?><div class="alert alert-error" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?>

        <div class="form-row">
            <div class="form-group <?php echo isset($erreurs['nom']) ? 'has-error' : ''; ?>">
                <label for="nom">Nom du produit</label>
                <input type="text" id="nom" name="nom" value="<?php echo e($produit['nom']); ?>" placeholder="Ex : Dattes Deglet Nour" data-rules="required|min:3|max:100">
                <?php echo erreurChamp('nom', $erreurs); ?>
            </div>
            <div class="form-group <?php echo isset($erreurs['idCategorie']) ? 'has-error' : ''; ?>">
                <label for="idCategorie">Catégorie</label>
                <select id="idCategorie" name="idCategorie" data-rules="required">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['idCategorie']; ?>" data-couleur="<?php echo e($c['couleur']); ?>" <?php echo $produit['idCategorie'] == $c['idCategorie'] ? 'selected' : ''; ?>><?php echo e($c['nom']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php echo erreurChamp('idCategorie', $erreurs); ?>
            </div>
        </div>

        <div class="form-group <?php echo isset($erreurs['description']) ? 'has-error' : ''; ?>">
            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Goût, utilisation, conditionnement..." data-rules="required|min:10"><?php echo e($produit['description']); ?></textarea>
            <?php echo erreurChamp('description', $erreurs); ?>
        </div>

        <div class="form-row three">
            <div class="form-group <?php echo isset($erreurs['prix']) ? 'has-error' : ''; ?>">
                <label for="prix">Prix (DT)</label>
                <input type="text" id="prix" name="prix" inputmode="decimal" value="<?php echo e($produit['prix']); ?>" placeholder="0,00" data-rules="required|positive">
                <?php echo erreurChamp('prix', $erreurs); ?>
            </div>
            <div class="form-group <?php echo isset($erreurs['unite']) ? 'has-error' : ''; ?>">
                <label for="unite">Unité</label>
                <select id="unite" name="unite" data-rules="required">
                    <?php foreach (Produit::unites() as $u): ?>
                        <option <?php echo $produit['unite'] === $u ? 'selected' : ''; ?>><?php echo $u; ?></option>
                    <?php endforeach; ?>
                </select>
                <?php echo erreurChamp('unite', $erreurs); ?>
            </div>
            <div class="form-group <?php echo isset($erreurs['stock']) ? 'has-error' : ''; ?>">
                <label for="stock">Stock</label>
                <input type="text" id="stock" name="stock" inputmode="numeric" value="<?php echo e($produit['stock']); ?>" placeholder="0" data-rules="required|integer">
                <?php echo erreurChamp('stock', $erreurs); ?>
            </div>
        </div>

        <div class="form-row three">
            <div class="form-group <?php echo isset($erreurs['origine']) ? 'has-error' : ''; ?>">
                <label for="origine">Région d'origine</label>
                <input type="text" id="origine" name="origine" list="regions" value="<?php echo e($produit['origine']); ?>" placeholder="Ex : Nabeul" data-rules="required|min:2">
                <datalist id="regions"><?php foreach ($regions as $r): ?><option value="<?php echo $r; ?>"><?php endforeach; ?></datalist>
                <?php echo erreurChamp('origine', $erreurs); ?>
            </div>
            <div class="form-group">
                <label for="moisDebut">Début de saison</label>
                <select id="moisDebut" name="moisDebut" data-season>
                    <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?php echo $m; ?>" <?php echo $produit['moisDebut'] == $m ? 'selected' : ''; ?>><?php echo nomMois($m); ?></option><?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="moisFin">Fin de saison</label>
                <select id="moisFin" name="moisFin" data-season>
                    <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?php echo $m; ?>" <?php echo $produit['moisFin'] == $m ? 'selected' : ''; ?>><?php echo nomMois($m); ?></option><?php endfor; ?>
                </select>
            </div>
        </div>
        <?php echo erreurChamp('saison', $erreurs); ?>

        <!-- aperçu du calendrier de saison (mis à jour par admin.js) -->
        <div class="season" id="seasonPreview" style="--cat: <?php echo e($couleurCat); ?>" aria-hidden="true">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <span class="<?php echo Produit::estDeSaison($produit['moisDebut'], $produit['moisFin'], $m) ? 'on' : ''; ?>"><?php echo nomMois($m, true); ?></span>
            <?php endfor; ?>
        </div>

        <div class="checks">
            <label class="checkbox"><input type="checkbox" name="bio" <?php echo $produit['bio'] ? 'checked' : ''; ?>> Produit bio</label>
            <label class="checkbox"><input type="checkbox" name="visible" <?php echo $produit['visible'] ? 'checked' : ''; ?>> Visible sur le site</label>
        </div>
    </section>

    <aside class="card sticky">
        <h2>Photo</h2>
        <img id="previewImg" class="preview-img" src="<?php echo IMG_URL . e($produit['image']); ?>" alt="Aperçu de la photo">
        <div class="form-group <?php echo isset($erreurs['image']) ? 'has-error' : ''; ?>">
            <label for="imageFichier"><?php echo icon('upload', 16); ?> Importer une photo</label>
            <input type="file" id="imageFichier" name="imageFichier" accept="image/jpeg,image/png,image/webp" data-rules="image">
            <?php echo erreurChamp('image', $erreurs); ?>
        </div>
        <p class="helper">... ou choisissez dans la galerie :</p>
        <div class="gallery-pick">
            <?php foreach ($galerie as $img): ?>
                <label title="<?php echo e($img); ?>">
                    <input type="radio" name="imageGalerie" value="<?php echo e($img); ?>" data-src="<?php echo IMG_URL . e($img); ?>" <?php echo $produit['image'] === $img ? 'checked' : ''; ?>>
                    <img src="<?php echo IMG_URL . e($img); ?>" alt="<?php echo e(pathinfo($img, PATHINFO_FILENAME)); ?>" loading="lazy">
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Ajouter le produit'; ?></button>
        <a href="<?php echo url('produits'); ?>" class="btn btn-ghost btn-block">Annuler</a>
    </aside>
</form>
<?php endif; ?>
