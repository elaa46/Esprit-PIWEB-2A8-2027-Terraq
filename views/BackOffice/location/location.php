<?php /* BackOffice/views/location.php : modifier une location (dates, quantité, statut) — le montant est recalculé */
$val = function ($champ, $defaut = '') use ($saisie) { return isset($saisie[$champ]) && is_string($saisie[$champ]) ? $saisie[$champ] : $defaut; };
$err = function ($champ) use ($erreurs) { return '<span class="field-error" data-for="' . $champ . '">' . e($erreurs[$champ] ?? '') . '</span>'; };
$l = $location;
$choisi = (int) $val('idMateriel', $l->getIdMateriel());
?>
<h1><?= e($titre) ?></h1>
<p class="sub">Client : <strong><?= e($l->getNomClient()) ?></strong> · montant actuel <?= dt($l->getMontant()) ?></p>
<section class="card" style="max-width:640px">
  <form method="post" action="index.php?page=location" data-validate="location" novalidate>
    <?= champCsrf() ?>
    <input type="hidden" name="action" value="enregistrerLocation">
    <input type="hidden" name="id" value="<?= (int) $l->getIdLocation() ?>">
    <label>Matériel<select name="idMateriel" data-rules="required" id="champMateriel">
      <?php foreach ($materiels as $m): ?>
        <option value="<?= (int) $m->getIdMateriel() ?>" data-prix="<?= e($m->getPrixJour()) ?>" <?= $choisi === (int) $m->getIdMateriel() ? 'selected' : '' ?>><?= e($m->getNom()) ?></option>
      <?php endforeach; ?>
    </select><?= $err('idMateriel') ?></label>
    <label>Quantité<input type="number" name="quantite" min="1" data-rules="required|entier" value="<?= e($val('quantite', $l->getQuantite())) ?>"><?= $err('quantite') ?></label>
    <div class="two">
      <label>Début<input type="date" name="dateDebut" data-rules="required|date" value="<?= e($val('dateDebut', $l->getDateDebut())) ?>"><?= $err('dateDebut') ?></label>
      <label>Fin<input type="date" name="dateFin" data-rules="required|date|after:dateDebut" value="<?= e($val('dateFin', $l->getDateFin())) ?>"><?= $err('dateFin') ?></label>
    </div>
    <label>Statut<select name="statut">
      <?php foreach (Location::STATUTS as $s): ?><option <?= $val('statut', $l->getStatut()) === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></label>
    <p class="resume" id="resume" data-remise-jours="<?= REMISE_DUREE_JOURS ?>" data-remise-taux="<?= REMISE_TAUX ?>"></p>
    <div class="actions"><button class="btn">Enregistrer</button><a class="btn secondaire" href="index.php?page=locations">Annuler</a></div>
  </form>
</section>
