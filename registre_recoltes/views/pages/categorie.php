<?php /* pages/categorie.php : formulaire d'ajout / modification d'une catégorie */
$c = $categorie;
$nom = isset($saisie['nom']) && is_string($saisie['nom']) ? $saisie['nom'] : ($c ? $c->getNom() : '');
?>
<div class="page-heading"><h1><?= e($titre) ?></h1></div>
<section class="panel">
    <form method="post" action="<?= e(url('categorie')) ?>" data-validate="categorie" novalidate>
        <?= champCsrf() ?>
        <input type="hidden" name="action" value="enregistrerCategorie">
        <input type="hidden" name="id" value="<?= (int) ($c ? $c->getId() : 0) ?>">
        <label>Nom de la catégorie<input name="nom" maxlength="60" data-rules="required|min:2|max:60" placeholder="Ex. Céréales" value="<?= e($nom) ?>">
            <span class="field-error" data-for="nom"><?= e($erreurs['nom'] ?? '') ?></span></label>
        <div class="actions"><button>Enregistrer la catégorie</button><a class="button secondary" href="<?= e(url('categories')) ?>">Annuler</a></div>
    </form>
</section>
