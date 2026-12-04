<?php
$isEdit = ($mode === 'edit');
$v = fn(string $k, $d = '') => $pratique[$k] ?? $d;
$err = fn(string $k) => $errors[$k] ?? '';
$action = $isEdit ? url($area, 'pratique', 'update', ['id' => $pratique['id']]) : url($area, 'pratique', 'store');
?>
<h1><?= $isEdit ? 'Modifier l\'action n°' . (int)$pratique['id'] : 'Ajouter une action durable' ?></h1>

<div class="detail-card">
  <form method="post" action="<?= e($action) ?>" data-validate="pratique" novalidate>
    <?= Auth::csrfField() ?>

    <div class="form-group <?= $err('titre') ? 'has-error' : '' ?>">
      <label for="titre">Titre <span class="required">*</span></label>
      <input type="text" id="titre" name="titre" maxlength="150" value="<?= e($v('titre')) ?>" placeholder="Ex : Installation de récupérateurs d'eau">
      <span class="field-error" data-for="titre"><?= e($err('titre')) ?></span>
    </div>

    <div class="form-group <?= $err('categorie') ? 'has-error' : '' ?>">
      <label for="categorie">Catégorie <span class="required">*</span></label>
      <select id="categorie" name="categorie">
        <option value="">-- Sélectionner --</option>
        <?php foreach (Pratique::CATEGORIES as $c): ?>
          <option value="<?= e($c) ?>" <?= $v('categorie') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="field-error" data-for="categorie"><?= e($err('categorie')) ?></span>
    </div>

    <div class="form-group <?= $err('statut') ? 'has-error' : '' ?>">
      <label for="statut">Statut</label>
      <select id="statut" name="statut">
        <?php foreach (Pratique::STATUTS as $s): ?>
          <option value="<?= e($s) ?>" <?= $v('statut', 'Planifiée') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="field-error" data-for="statut"><?= e($err('statut')) ?></span>
    </div>

    <div class="form-group <?= $err('date_application') ? 'has-error' : '' ?>">
      <label for="date_application">Date d'application</label>
      <input type="date" id="date_application" name="date_application" value="<?= e($v('date_application')) ?>">
      <span class="field-error" data-for="date_application"><?= e($err('date_application')) ?></span>
    </div>

    <div class="form-group <?= $err('exploitation_id') ? 'has-error' : '' ?>">
      <label for="exploitation_id">Exploitation <span class="required">*</span></label>
      <select id="exploitation_id" name="exploitation_id">
        <option value="">-- Sélectionner --</option>
        <?php foreach ($exploitations as $x): ?>
          <option value="<?= (int)$x['id'] ?>" <?= (int)$v('exploitation_id') === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="field-error" data-for="exploitation_id"><?= e($err('exploitation_id')) ?></span>
    </div>

    <div class="form-group <?= $err('description') ? 'has-error' : '' ?>">
      <label for="description">Description</label>
      <textarea id="description" name="description" maxlength="1000" placeholder="Décrivez l'action durable et ses objectifs..."><?= e($v('description')) ?></textarea>
      <span class="field-error" data-for="description"><?= e($err('description')) ?></span>
    </div>

    <p class="form-note">
      <strong>Valider les données :</strong> Titre obligatoire · une action Planifiée ne peut pas avoir de date passée · une action Réalisée exige une date (non future).
    </p>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Enregistrer</button>
      <a href="<?= e(url($area, 'pratique')) ?>" class="btn btn-secondary">Annuler</a>
    </div>
  </form>
</div>
