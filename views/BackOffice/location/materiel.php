<?php /* BackOffice/views/materiel.php : ajouter / modifier un matériel (contrôle JS + PHP) */
$val = function ($champ, $defaut = '') use ($saisie) { return isset($saisie[$champ]) && is_string($saisie[$champ]) ? $saisie[$champ] : $defaut; };
$err = function ($champ) use ($erreurs) { return '<span class="field-error" data-for="' . $champ . '">' . e($erreurs[$champ] ?? '') . '</span>'; };
$m = $materiel;
$cat = $val('categorie', $m ? $m->getCategorie() : '');
$dispo = $saisie ? !empty($saisie['disponible']) : ($m ? $m->isDisponible() : true);
?>
<h1><?= e($titre) ?></h1>
<section class="card" style="max-width:640px">
  <form method="post" action="index.php?page=materiel" data-validate="materiel" novalidate>
    <?= champCsrf() ?>
    <input type="hidden" name="action" value="enregistrerMateriel">
    <input type="hidden" name="id" value="<?= (int) ($m ? $m->getIdMateriel() : 0) ?>">
    <label>Nom<input name="nom" maxlength="100" data-rules="required|min:3|max:100" value="<?= e($val('nom', $m ? $m->getNom() : '')) ?>"><?= $err('nom') ?></label>
    <label>Catégorie<select name="categorie" data-rules="required"><option value="">Choisir…</option>
      <?php foreach (Materiel::CATEGORIES as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select><?= $err('categorie') ?></label>
    <label>Description<input name="description" maxlength="500" data-rules="max:500" value="<?= e($val('description', $m ? $m->getDescription() : '')) ?>"><?= $err('description') ?></label>
    <div class="two">
      <label>Prix par jour (DT)<input name="prixJour" inputmode="decimal" data-rules="required|prix" value="<?= e($val('prixJour', $m ? $m->getPrixJour() : '')) ?>"><?= $err('prixJour') ?></label>
      <label>Nombre d'exemplaires<input type="number" name="quantiteTotale" min="1" max="100" data-rules="required|entier" value="<?= e($val('quantiteTotale', $m ? $m->getQuantiteTotale() : 1)) ?>"><?= $err('quantiteTotale') ?></label>
    </div>
    <label class="check"><input type="checkbox" name="disponible" value="1" <?= $dispo ? 'checked' : '' ?>> Proposé à la location</label>
    <div class="actions"><button class="btn">Enregistrer</button><a class="btn secondaire" href="index.php?page=materiels">Annuler</a></div>
  </form>
</section>
