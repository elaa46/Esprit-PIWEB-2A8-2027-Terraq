<?php /* FrontOffice/views/mes-locations.php : les locations du membre connecté (modifier / annuler avant le début) */ ?>
<div class="row-head"><h1>Mes locations</h1><a class="btn" href="index.php">Louer du matériel</a></div>
<p class="sub">Vous pouvez modifier ou annuler une location tant qu'elle n'a pas commencé.</p>
<section class="card">
  <?php if (!$locations): ?>
    <p class="empty">Vous n'avez encore aucune location.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Matériel</th><th>Quantité</th><th>Période</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($locations as $l): $periode = $l->getPeriode(); ?>
      <tr>
        <td><strong><?= e($l->getNomMateriel()) ?></strong></td>
        <td><?= (int) $l->getQuantite() ?></td>
        <td><?= dateFr($l->getDateDebut()) ?> → <?= dateFr($l->getDateFin()) ?> (<?= $l->getNbJours() ?> j)<br><span class="tag <?= $periode === 'à venir' ? 'avenir' : ($periode === 'terminée' ? 'fin' : ($periode === 'annulée' ? 'annulee' : '')) ?>"><?= e($periode) ?></span></td>
        <td><?= dt($l->getMontant()) ?></td>
        <td><span class="tag <?= $l->getStatut() === 'Confirmée' ? 'ok' : ($l->getStatut() === 'Annulée' ? 'annulee' : 'attente') ?>"><?= e($l->getStatut()) ?></span></td>
        <td>
          <?php if ($l->estModifiable()): ?>
            <a class="btn petit secondaire" href="index.php?page=louer&amp;id=<?= (int) $l->getIdLocation() ?>">Modifier</a>
            <form class="inline" method="post" action="index.php?page=mes-locations" data-confirm="Annuler cette location ?">
              <?= champCsrf() ?><input type="hidden" name="action" value="annuler"><input type="hidden" name="id" value="<?= (int) $l->getIdLocation() ?>">
              <button class="btn petit danger">Annuler</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
