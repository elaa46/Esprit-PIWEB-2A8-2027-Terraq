<?php /* pages/recolte.php : formulaire d'ajout / modification d'une récolte (validation JS + PHP) */
$val = function ($champ, $defaut = '') use ($saisie) {
    return isset($saisie[$champ]) && is_string($saisie[$champ]) ? $saisie[$champ] : $defaut;
};
$err = function ($champ) use ($erreurs) {
    return '<span class="field-error" data-for="' . $champ . '">' . e($erreurs[$champ] ?? '') . '</span>';
};
$aujourdhui = date('Y-m-d');
$r = $recolte;
?>
<div class="page-heading"><h1><?= e($titre) ?></h1></div>
<?php if (!$categories): ?>
    <section class="panel"><p>Créez d’abord une catégorie pour classer la récolte.</p>
        <a class="button" href="<?= e(url('categorie')) ?>">Créer une catégorie</a></section>
<?php else: ?>
<section class="panel">
    <form method="post" action="<?= e(url('recolte')) ?>" data-validate="recolte" novalidate>
        <?= champCsrf() ?>
        <input type="hidden" name="action" value="enregistrerRecolte">
        <input type="hidden" name="id" value="<?= (int) ($r ? $r->getId() : 0) ?>">
        <fieldset><legend>Culture et parcelle</legend><div class="grid">
            <label>Culture<input name="culture" maxlength="100" data-rules="required|min:2|max:100" value="<?= e($val('culture', $r ? $r->getCulture() : '')) ?>" placeholder="Ex. Blé dur"><?= $err('culture') ?></label>
            <label>Parcelle<input name="parcelle" maxlength="100" data-rules="required|min:2|max:100" value="<?= e($val('parcelle', $r ? $r->getParcelle() : '')) ?>" placeholder="Ex. Champ nord"><?= $err('parcelle') ?></label>
            <label>Catégorie<select name="categorie_id" data-rules="required"><option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $c): $choisie = (int) $val('categorie_id', $r ? $r->getIdCategorie() : 0); ?>
                    <option value="<?= (int) $c->getId() ?>" <?= $choisie === (int) $c->getId() ? 'selected' : '' ?>><?= e($c->getNom()) ?></option>
                <?php endforeach; ?>
            </select><?= $err('categorie_id') ?></label>
        </div></fieldset>
        <fieldset><legend>Mesure de la récolte</legend><div class="grid">
            <label>Date de récolte<input type="date" name="date_recolte" max="<?= e($aujourdhui) ?>" data-rules="required|date|notfuture" value="<?= e($val('date_recolte', $r ? $r->getDateRecolte() : $aujourdhui)) ?>"><?= $err('date_recolte') ?></label>
            <label>Quantité (kg)<input type="text" inputmode="decimal" name="poids" data-rules="required|poids" value="<?= e($val('poids', $r ? $r->getPoids() : '')) ?>" placeholder="Ex. 125,5"><?= $err('poids') ?></label>
        </div>
        <label>Observations (facultatif)<textarea name="notes" maxlength="1000" rows="3" data-rules="max:1000"><?= e($val('notes', $r ? $r->getNotes() : '')) ?></textarea><?= $err('notes') ?></label>
        </fieldset>
        <div class="actions"><button>Enregistrer la récolte</button><a class="button secondary" href="<?= e(url('registre')) ?>">Annuler</a></div>
    </form>
</section>
<?php endif; ?>
