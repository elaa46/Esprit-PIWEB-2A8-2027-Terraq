<?php /* FrontOffice/views/louer.php : formulaire de location (contrôle JS + PHP, montant calculé en direct) */
$val = function ($champ, $defaut = '') use ($saisie) { return isset($saisie[$champ]) && is_string($saisie[$champ]) ? $saisie[$champ] : $defaut; };
$err = function ($champ) use ($erreurs) { return '<span class="field-error" data-for="' . $champ . '">' . e($erreurs[$champ] ?? '') . '</span>'; };
$demain = date('Y-m-d', strtotime('+1 day'));
?>
<h1><?= e($titre) ?></h1>
<p class="sub">Le montant est calculé automatiquement : jours × prix par jour × quantité (− <?= (int) (REMISE_TAUX * 100) ?> % dès <?= REMISE_DUREE_JOURS ?> jours).</p>
<section class="card" style="max-width:640px">
  <form method="post" action="index.php?page=louer" data-validate="location" novalidate>
    <?= champCsrf() ?>
    <input type="hidden" name="action" value="louer">
    <input type="hidden" name="id" value="<?= (int) ($location ? $location->getIdLocation() : 0) ?>">
    <label>Matériel
      <select name="idMateriel" data-rules="required" id="champMateriel">
        <option value="">Choisir…</option>
        <?php foreach ($materiels as $m): ?>
          <option value="<?= (int) $m->getIdMateriel() ?>" data-prix="<?= e($m->getPrixJour()) ?>" data-stock="<?= (int) $m->getQuantiteTotale() ?>" <?= $materielChoisi === (int) $m->getIdMateriel() ? 'selected' : '' ?>>
            <?= e($m->getNom()) ?> — <?= dt($m->getPrixJour()) ?>/jour (<?= (int) $m->getQuantiteTotale() ?> ex.)
          </option>
        <?php endforeach; ?>
      </select><?= $err('idMateriel') ?></label>
    <label>Quantité<input type="number" name="quantite" min="1" data-rules="required|entier" value="<?= e($val('quantite', $location ? $location->getQuantite() : 1)) ?>"><?= $err('quantite') ?></label>
    <div class="two">
      <label>Début<input type="date" name="dateDebut" min="<?= date('Y-m-d') ?>" data-rules="required|date|notpast" value="<?= e($val('dateDebut', $location ? $location->getDateDebut() : $demain)) ?>"><?= $err('dateDebut') ?></label>
      <label>Fin<input type="date" name="dateFin" min="<?= date('Y-m-d') ?>" data-rules="required|date|after:dateDebut" value="<?= e($val('dateFin', $location ? $location->getDateFin() : $demain)) ?>"><?= $err('dateFin') ?></label>
    </div>
    <p class="resume" id="resume" data-remise-jours="<?= REMISE_DUREE_JOURS ?>" data-remise-taux="<?= REMISE_TAUX ?>">Choisissez un matériel et des dates pour voir le montant.</p>
    <div class="actions">
      <button class="btn"><?= $location ? 'Enregistrer les modifications' : 'Envoyer la demande' ?></button>
      <a class="btn secondaire" href="index.php?page=<?= $location ? 'mes-locations' : 'catalogue' ?>">Annuler</a>
    </div>
  </form>
</section>
