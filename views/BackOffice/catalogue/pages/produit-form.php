<?php
$action = $modeEdition ? url('produit-modifier', ['id' => $produit['idProduit']]) : url('produit-ajouter');
$regions = ['Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Bizerte', 'Béja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse',
            'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid', 'Gabès', 'Médenine', 'Tozeur', 'Gafsa', 'Kébili'];
$couleurCat = '#15803D';
foreach ($categories as $c) {  // on parcourt chaque élément de $categories
    if ($c['idCategorie'] == $produit['idCategorie']) $couleurCat = $c['couleur'];
}
?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1><?php echo $modeEdition ? 'Modifier le produit' : 'Nouveau produit'; ?></h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('produits'); ?>">Produits</a> / <span><?php echo $modeEdition ? e($produit['nom']) : 'Ajouter'; ?></span></nav> <!-- navigation -->
    </div>
</div>

<?php if (!$categories): ?> <!-- affiché seulement si la condition est vraie -->
    <section class="card"> <!-- section « card » -->
        <p>Il faut d'abord créer au moins une catégorie.</p> <!-- paragraphe -->
        <a href="<?php echo url('categorie-ajouter'); ?>" class="btn btn-primary">Créer une catégorie</a> <!-- lien -->
    </section> <!-- fin de section -->
<?php else: ?> <!-- sinon -->
<form method="post" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="form-layout" novalidate data-validate> <!-- formulaire envoyé en POST -->
    <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->
    <section class="card"> <!-- section « card » -->
        <?php if ($erreurs): ?><div class="alert alert-error" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['nom']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="nom">Nom du produit</label> <!-- étiquette du champ -->
                <input type="text" id="nom" name="nom" value="<?php echo e($produit['nom']); ?>" placeholder="Ex : Dattes Deglet Nour" data-rules="required|min:3|max:100"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('nom', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo isset($erreurs['idCategorie']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="idCategorie">Catégorie</label> <!-- étiquette du champ -->
                <select id="idCategorie" name="idCategorie" data-rules="required"> <!-- liste déroulante -->
                    <option value="">-- Choisir --</option> <!-- choix de la liste -->
                    <?php foreach ($categories as $c): ?> <!-- boucle : un passage par élément de $categories -->
                        <option value="<?php echo $c['idCategorie']; ?>" data-couleur="<?php echo e($c['couleur']); ?>" <?php echo $produit['idCategorie'] == $c['idCategorie'] ? 'selected' : ''; ?>><?php echo e($c['nom']); ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php echo erreurChamp('idCategorie', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-group <?php echo isset($erreurs['description']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="description">Description</label> <!-- étiquette du champ -->
            <textarea id="description" name="description" placeholder="Goût, utilisation, conditionnement..." data-rules="required|min:10"><?php echo e($produit['description']); ?></textarea> <!-- zone de texte -->
            <?php echo erreurChamp('description', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-row three"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['prix']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="prix">Prix (DT)</label> <!-- étiquette du champ -->
                <input type="text" id="prix" name="prix" inputmode="decimal" value="<?php echo e($produit['prix']); ?>" placeholder="0,00" data-rules="required|positive"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('prix', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo isset($erreurs['unite']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="unite">Unité</label> <!-- étiquette du champ -->
                <select id="unite" name="unite" data-rules="required"> <!-- liste déroulante -->
                    <?php foreach ($unites as $u): ?> <!-- boucle : un passage par élément de $unites -->
                        <option <?php echo $produit['unite'] === $u ? 'selected' : ''; ?>><?php echo $u; ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php echo erreurChamp('unite', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo isset($erreurs['stock']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="stock">Stock</label> <!-- étiquette du champ -->
                <input type="text" id="stock" name="stock" inputmode="numeric" value="<?php echo e($produit['stock']); ?>" placeholder="0" data-rules="required|integer"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('stock', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-row three"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['origine']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="origine">Région d'origine</label> <!-- étiquette du champ -->
                <input type="text" id="origine" name="origine" list="regions" value="<?php echo e($produit['origine']); ?>" placeholder="Ex : Nabeul" data-rules="required|min:2"> <!-- champ de saisie (text) -->
                <datalist id="regions"><?php foreach ($regions as $r): ?><option value="<?php echo $r; ?>"><?php endforeach; ?></datalist>
                <?php echo erreurChamp('origine', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="moisDebut">Début de saison</label> <!-- étiquette du champ -->
                <select id="moisDebut" name="moisDebut" data-season> <!-- liste déroulante -->
                    <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?php echo $m; ?>" <?php echo $produit['moisDebut'] == $m ? 'selected' : ''; ?>><?php echo nomMois($m); ?></option><?php endfor; ?> <!-- boucle -->
                </select>
            </div>
            <div class="form-group"> <!-- bloc « form-group » -->
                <label for="moisFin">Fin de saison</label> <!-- étiquette du champ -->
                <select id="moisFin" name="moisFin" data-season> <!-- liste déroulante -->
                    <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?php echo $m; ?>" <?php echo $produit['moisFin'] == $m ? 'selected' : ''; ?>><?php echo nomMois($m); ?></option><?php endfor; ?> <!-- boucle -->
                </select>
            </div>
        </div>
        <?php echo erreurChamp('saison', $erreurs); ?> <!-- valeur affichée par PHP -->

        <!-- aperçu du calendrier de saison (mis à jour par admin.js) -->
        <div class="season" id="seasonPreview" style="--cat: <?php echo e($couleurCat); ?>" aria-hidden="true"> <!-- bloc « season » -->
            <?php for ($m = 1; $m <= 12; $m++): ?> <!-- boucle -->
                <span class="<?php echo ProduitController::estDeSaison($produit['moisDebut'], $produit['moisFin'], $m) ? 'on' : ''; ?>"><?php echo nomMois($m, true); ?></span>
            <?php endfor; ?> <!-- fin de la boucle -->
        </div>

        <div class="checks"> <!-- bloc « checks » -->
            <label class="checkbox"><input type="checkbox" name="bio" <?php echo $produit['bio'] ? 'checked' : ''; ?>> Produit bio</label> <!-- étiquette du champ -->
            <label class="checkbox"><input type="checkbox" name="visible" <?php echo $produit['visible'] ? 'checked' : ''; ?>> Visible sur le site</label> <!-- étiquette du champ -->
        </div>
    </section> <!-- fin de section -->

    <aside class="card sticky"> <!-- colonne latérale -->
        <h2>Photo</h2> <!-- titre de section -->
        <img id="previewImg" class="preview-img" src="<?php echo IMG_URL . e($produit['image']); ?>" alt="Aperçu de la photo"> <!-- image (alt = texte pour l'accessibilité) -->
        <div class="form-group <?php echo isset($erreurs['image']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="imageFichier"><?php echo icon('upload', 16); ?> Importer une photo</label> <!-- étiquette du champ -->
            <input type="file" id="imageFichier" name="imageFichier" accept="image/jpeg,image/png,image/webp" data-rules="image"> <!-- champ de saisie (file) -->
            <?php echo erreurChamp('image', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>
        <p class="helper">... ou choisissez dans la galerie :</p> <!-- paragraphe -->
        <div class="gallery-pick"> <!-- bloc « gallery-pick » -->
            <?php foreach ($galerie as $img): ?> <!-- boucle : un passage par élément de $galerie -->
                <label title="<?php echo e($img); ?>"> <!-- étiquette du champ -->
                    <input type="radio" name="imageGalerie" value="<?php echo e($img); ?>" data-src="<?php echo IMG_URL . e($img); ?>" <?php echo $produit['image'] === $img ? 'checked' : ''; ?>> <!-- champ de saisie (radio) -->
                    <img src="<?php echo IMG_URL . e($img); ?>" alt="<?php echo e(pathinfo($img, PATHINFO_FILENAME)); ?>" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
                </label>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Ajouter le produit'; ?></button> <!-- bouton d'envoi -->
        <a href="<?php echo url('produits'); ?>" class="btn btn-ghost btn-block">Annuler</a> <!-- lien -->
    </aside> <!-- fin de aside -->
</form> <!-- fin de form -->
<?php endif; ?> <!-- fin de la condition -->
