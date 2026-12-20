<h1>Tableau de bord</h1>

<div class="stats-grid stats-4">
  <div class="card"><div class="card-title">Exploitations</div><div class="card-value"><?= count($scores) ?></div></div>
  <div class="card"><div class="card-title">Total des actions</div><div class="card-value"><?= $stats['total'] ?></div></div>
  <div class="card"><div class="card-title">Réalisées</div><div class="card-value"><?= $stats['realisees'] ?></div>
    <div class="card-subtitle"><?= $stats['en_cours'] ?> en cours · <?= $stats['planifiees'] ?> planifiées</div></div>
  <div class="card <?= $retards ? 'card-alert' : '' ?>"><div class="card-title">Actions en retard</div><div class="card-value"><?= count($retards) ?></div></div>
</div>

<h2 class="section-title">Score de durabilité par exploitation</h2>
<div class="table-container">
  <table>
    <thead><tr><th>Exploitation</th><th>Actions</th><th>Réalisées</th><th>Score</th><th>Niveau</th></tr></thead>
    <tbody>
      <?php foreach ($scores as $s):
        $t = (int)$s['nb_actions']; $score = $t ? (int)round($s['nb_realisees'] * 100 / $t) : 0;
        $niveau = $score >= 70 ? 'Excellent' : ($score >= 40 ? 'Bon' : 'À améliorer'); ?>
        <tr>
          <td><a class="link" href="<?= e(url('back', 'exploitation', 'show', ['id' => $s['id']])) ?>"><?= e($s['nom']) ?></a></td>
          <td><?= $t ?></td><td><?= (int)$s['nb_realisees'] ?></td>
          <td><div class="progress"><span style="width:<?= $score ?>%"></span></div> <?= $score ?>%</td>
          <td><?= $niveau ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="legend">Score = actions réalisées ÷ total des actions de l'exploitation (règle métier avancée).</div>

<h2 class="section-title">Répartition par catégorie</h2>
<div class="table-container">
  <table>
    <thead><tr><th>Catégorie</th><th>Nombre d'actions</th></tr></thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
        <tr><td><?= e($c['categorie']) ?></td>
        <td><div class="progress"><span style="width:<?= $stats['total'] ? round($c['nb'] * 100 / $stats['total']) : 0 ?>%"></span></div> <?= (int)$c['nb'] ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2 class="section-title">Actions planifiées en retard</h2>
<div class="table-container">
  <table>
    <thead><tr><th>Action</th><th>Exploitation</th><th>Date prévue</th><th></th></tr></thead>
    <tbody>
      <?php if (!$retards): ?><tr><td colspan="4" class="empty">Aucune action en retard 🎉</td></tr><?php endif; ?>
      <?php foreach ($retards as $r): ?>
        <tr>
          <td><?= e($r['titre']) ?></td><td><?= e($r['exploitation_nom']) ?></td><td><?= date_fr($r['date_application']) ?></td>
          <td class="table-actions"><a class="btn btn-secondary btn-sm" href="<?= e(url('back', 'pratique', 'edit', ['id' => $r['id']])) ?>">Replanifier</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
