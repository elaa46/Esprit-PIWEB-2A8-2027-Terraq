<h1>Pratiques durables</h1>

<div class="stats-grid">
  <div class="card"><div class="card-title">Total des actions</div><div class="card-value"><?= $stats['total'] ?></div></div>
  <div class="card"><div class="card-title">Actions réalisées</div><div class="card-value"><?= $stats['realisees'] ?></div></div>
  <div class="card">
    <div class="card-title">En cours et planifiées</div>
    <div class="card-value"><?= $stats['en_cours'] + $stats['planifiees'] ?></div>
    <div class="card-subtitle"><?= $stats['en_cours'] ?> en cours · <?= $stats['planifiees'] ?> planifiées</div>
  </div>
</div>

<form class="toolbar" id="filter-form" method="get" action="<?= e(entry($area)) ?>" data-target="#liste" autocomplete="off">
  <input type="hidden" name="c" value="pratique">
  <input type="hidden" name="page" value="<?= (int)$filters['page'] ?>">
  <?php if ($area === 'front'): ?>
    <?php $sortNow = $filters['sort'] . '-' . $filters['dir']; ?>
  <?php else: ?>
    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
    <input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
  <?php endif; ?>
  <div class="toolbar-search">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Rechercher par titre ou exploitation..." aria-label="Rechercher une action">
  </div>
  <div class="toolbar-filters">
    <select name="categorie" aria-label="Filtrer par catégorie">
      <option value="">Catégorie : Toutes</option>
      <?php foreach (Pratique::CATEGORIES as $c): ?>
        <option value="<?= e($c) ?>" <?= $filters['categorie'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="statut" aria-label="Filtrer par statut">
      <option value="">Statut : Tous</option>
      <?php foreach (Pratique::STATUTS as $s): ?>
        <option value="<?= e($s) ?>" <?= $filters['statut'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="exploitation" aria-label="Filtrer par exploitation">
      <option value="">Exploitation : Toutes</option>
      <?php foreach ($exploitations as $x): ?>
        <option value="<?= (int)$x['id'] ?>" <?= $filters['exploitation'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['nom']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($area === 'front'): ?>
      <select name="sort" aria-label="Trier les actions">
        <?php foreach (['date-desc' => 'Tri : Plus récentes', 'date-asc' => 'Tri : Plus anciennes', 'titre-asc' => 'Tri : Titre A → Z',
                        'categorie-asc' => 'Tri : Catégorie', 'exploitation-asc' => 'Tri : Exploitation', 'statut-asc' => 'Tri : Statut'] as $val => $label): ?>
          <option value="<?= e($val) ?>" <?= $sortNow === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <noscript><button type="submit" class="btn btn-secondary">Filtrer</button></noscript>
    <a href="<?= e(url($area, 'pratique')) ?>" class="btn btn-secondary">Réinitialiser</a>
    <a href="<?= e(url($area, 'pratique', 'create')) ?>" class="btn btn-primary">+ Ajouter</a>
  </div>
</form>

<div id="liste"><?php require $this->vue($area === 'front' ? 'pratiques/_cards' : 'pratiques/_table'); ?></div>
