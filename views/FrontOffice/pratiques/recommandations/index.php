<div class="recommend-heading">
  <div>
    <h1>Recommandations intelligentes</h1>
    <p class="muted"><?= e($farm['nom']) ?> · <?= e($farm['localisation']) ?> · <?= number_format((float)$farm['superficie'], 2, ',', ' ') ?> ha</p>
  </div>
  <a class="btn btn-secondary" href="<?= e(url($area, 'exploitation', 'show', ['id' => $farm['id']])) ?>">Retour à l'exploitation</a>
</div>

<div class="detail-card recommend-profile">
  <h2>Évaluer les besoins de l'exploitation</h2>
  <p class="muted">Évaluez les besoins actuels de 0 (aucun) à 5 (prioritaire).</p>
  <form method="post" action="<?= e(url($area, 'recommandation', 'generate', ['id' => $farm['id']])) ?>">
    <?= Auth::csrfField() ?>
    <div class="needs-grid">
      <?php foreach (Recommandation::NEEDS as $category => $label): ?>
        <div class="form-group <?= isset($errors[$category]) ? 'has-error' : '' ?>">
          <label for="need-<?= e(cat_class($category)) ?>"><?= e($label) ?></label>
          <select id="need-<?= e(cat_class($category)) ?>" name="needs[<?= e($category) ?>]">
            <?php foreach ([0 => '0 — Aucun', 1 => '1 — Faible', 2 => '2 — Modéré', 3 => '3 — Moyen', 4 => '4 — Important', 5 => '5 — Prioritaire'] as $number => $caption): ?>
              <option value="<?= $number ?>" <?= $needs[$category] === $number ? 'selected' : '' ?>><?= e($caption) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="field-error"><?= e($errors[$category] ?? '') ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($aiConfigured): ?>
      <label class="ai-option">
        <input type="checkbox" name="use_ai" value="1" <?= $useAI ? 'checked' : '' ?>>
        Personnaliser les recommandations avec Google Gemini
      </label>
      <p class="muted">Les besoins et les données agricoles de l'exploitation sont transmis à Google Gemini pour générer les explications.</p>
    <?php else: ?>
      <p class="form-note">L'analyse IA sera disponible après la configuration de la clé Gemini.</p>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit">Générer mes recommandations</button>
  </form>
</div>

<?php if ($generated && !$errors): ?>
  <h2 class="section-title">Pratiques recommandées</h2>
  <?php if ($aiMessage): ?><p class="form-note"><?= e($aiMessage) ?></p><?php endif; ?>
  <p class="muted">Score de pertinence sur 100 · besoin (60), compatibilité avec la culture (25), superficie (15). Les actions déjà enregistrées sont exclues.</p>
  <?php if (!$recommendations): ?>
    <div class="detail-card">Aucune nouvelle pratique correspondant aux besoins sélectionnés.</div>
  <?php endif; ?>
  <div class="recommend-list">
    <?php foreach ($recommendations as $item): ?>
      <article class="recommend-card">
        <div class="recommend-card-top">
          <div>
            <span class="badge badge-planifiee"><?= e($item['categorie']) ?> · Priorité <?= e(mb_strtolower($item['priority'])) ?></span>
            <h3><?= e($item['titre']) ?></h3>
          </div>
          <div class="recommend-score"><strong><?= (int)$item['score'] ?></strong><span>/ 100</span></div>
        </div>
        <div class="progress recommend-bar" aria-label="Pertinence <?= (int)$item['score'] ?> sur 100"><span style="width:<?= (int)$item['score'] ?>%"></span></div>
        <div class="score-parts">
          <span>Besoin <?= (int)$item['need'] * 12 ?>/60</span>
          <span>Culture <?= (int)$item['crop_points'] ?>/25</span>
          <span>Superficie <?= (int)$item['area_points'] ?>/15</span>
        </div>
        <p><?= e($item['description']) ?></p>
        <?php if (isset($analysis[$item['code']])): ?>
          <div class="ai-insight">
            <strong>Analyse IA</strong>
            <p><?= e($analysis[$item['code']]['explication']) ?></p>
            <p><strong>Première étape</strong> <?= e($analysis[$item['code']]['premiere_etape']) ?></p>
          </div>
        <?php endif; ?>
        <a class="btn btn-primary btn-sm" href="#modal-plan-<?= e($item['code']) ?>">Planifier cette action</a>
      </article>
      <div id="modal-plan-<?= e($item['code']) ?>" class="modal" role="dialog" aria-modal="true" aria-labelledby="plan-title-<?= e($item['code']) ?>">
        <div class="modal-content">
          <h3 id="plan-title-<?= e($item['code']) ?>">Confirmer la planification</h3>
          <p>Ajouter <strong>« <?= e($item['titre']) ?> »</strong> aux pratiques de <?= e($farm['nom']) ?> ?</p>
          <p class="muted">L'action sera créée avec le statut Planifiée.</p>
          <form method="post" action="<?= e(url($area, 'recommandation', 'plan', ['id' => $farm['id']])) ?>">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="recommendation" value="<?= e($item['code']) ?>">
            <div class="form-group">
              <label for="date-<?= e($item['code']) ?>">Date prévue (facultative)</label>
              <input type="date" id="date-<?= e($item['code']) ?>" name="date_application" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="modal-actions">
              <button class="btn btn-primary" type="submit">Confirmer</button>
              <a class="btn btn-secondary" href="#">Annuler</a>
            </div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
