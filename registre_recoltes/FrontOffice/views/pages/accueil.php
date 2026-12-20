<?php /* pages/accueil.php : vue d'ensemble du registre + bilan par catégorie (règle avancée) */
$poidsTotal = array_sum(array_map(function ($r) { return $r->getPoids(); }, $recoltes));
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow"><?= $adminMode ? 'Administration' : 'Mon exploitation' ?></p>
        <h1><?= $adminMode ? 'Registre de ' . e($nomProprietaire) : 'Bonjour ' . e($compte['prenom']) ?></h1>
        <p><?= $categories ? 'Consultez vos dernières récoltes ou ajoutez la pesée du jour.' : 'Pour commencer votre registre, créez une catégorie, par exemple « Céréales ».' ?></p>
        <a class="button" href="<?= e(url($categories ? 'recolte' : 'categorie')) ?>"><?= $categories ? 'Ajouter une récolte' : 'Créer ma première catégorie' ?></a>
    </div>
    <div class="hero-art" aria-hidden="true"></div>
</section>

<div class="metrics">
    <div class="metric"><span>Poids total récolté</span><strong><?= e(kg($poidsTotal)) ?></strong></div>
    <div class="metric"><span>Récoltes enregistrées</span><strong><?= count($recoltes) ?></strong></div>
    <div class="metric"><span>Catégories</span><strong><?= count($categories) ?></strong></div>
</div>

<?php if ($bilan): ?>
<section class="panel">
    <div class="section-title"><h2>Bilan par catégorie</h2><small class="muted">Part de chaque catégorie dans le poids total</small></div>
    <div class="scroll"><table>
        <thead><tr><th scope="col">Catégorie</th><th scope="col">Récoltes</th><th scope="col">Poids total</th><th scope="col">Part</th><th scope="col">Dernière récolte</th></tr></thead>
        <tbody>
        <?php foreach ($bilan as $b): ?>
            <tr>
                <td><span class="tag"><?= e($b['nom']) ?></span></td>
                <td><?= (int) $b['nb'] ?></td>
                <td><?= e(kg($b['total'])) ?></td>
                <td><div class="barre"><span style="width:<?= (int) $b['part'] ?>%"></span></div> <?= (int) $b['part'] ?> %</td>
                <td><?= $b['derniere'] ? e(dateFr($b['derniere'])) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="section-title"><h2>Dernières récoltes</h2><a href="<?= e(url('registre')) ?>">Voir le registre</a></div>
    <?php if (!$recoltes): ?>
        <p class="empty">Vos récoltes apparaîtront ici après la première saisie.</p>
    <?php else: ?>
        <ul class="item-list">
            <?php foreach (array_slice($recoltes, 0, 3) as $r): ?>
                <li><div><a href="<?= e(url('fiche', ['id' => $r->getId()])) ?>"><strong><?= e($r->getCulture()) ?></strong></a>
                    <br><small><?= e($r->getParcelle()) ?> · <?= e(dateFr($r->getDateRecolte())) ?></small></div>
                    <strong><?= e(kg($r->getPoids())) ?></strong></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
