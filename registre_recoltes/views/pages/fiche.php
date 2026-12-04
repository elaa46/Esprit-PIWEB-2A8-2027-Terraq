<?php /* pages/fiche.php : détail d'une récolte + suppression */ $r = $recolte; ?>
<div class="page-heading">
    <div><p class="eyebrow">Fiche de récolte</p><h1><?= e($r->getCulture()) ?></h1></div>
    <a class="button" href="<?= e(url('recolte', ['id' => $r->getId()])) ?>">Modifier la récolte</a>
</div>
<section class="panel"><span class="tag"><?= e($r->getNomCategorie()) ?></span>
    <dl class="detail">
        <dt>Quantité récoltée</dt><dd><?= e(kg($r->getPoids())) ?></dd>
        <dt>Parcelle</dt><dd><?= e($r->getParcelle()) ?></dd>
        <dt>Date de récolte</dt><dd><?= e(dateFr($r->getDateRecolte())) ?></dd>
        <dt>Observations</dt><dd><?= nl2br(e($r->getNotes() !== '' ? $r->getNotes() : 'Aucune observation.')) ?></dd>
    </dl>
    <div class="actions">
        <a class="button secondary" href="<?= e(url('registre')) ?>">Retour au registre</a>
        <form method="post" action="<?= e(url('registre')) ?>" data-confirm="Supprimer cette récolte ?">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="supprimerRecolte">
            <input type="hidden" name="id" value="<?= (int) $r->getId() ?>">
            <button class="danger">Supprimer</button>
        </form>
    </div>
</section>
