<?php /* pages/registre.php : liste des récoltes (jointure avec la catégorie), recherche, filtre et tri */ ?>
<div class="page-heading">
    <div><h1>Registre des récoltes</h1><p>Retrouvez une récolte par culture, parcelle ou catégorie.</p></div>
    <?php if ($categories): ?><a class="button" href="<?= e(url('recolte')) ?>">Ajouter une récolte</a><?php endif; ?>
</div>
<section class="panel" aria-label="Liste des récoltes">
    <?php if ($total): ?>
    <form class="filters" method="get" action="index.php">
        <input type="hidden" name="page" value="registre">
        <?php if ($adminMode): ?><input type="hidden" name="owner" value="<?= (int) $owner ?>"><?php endif; ?>
        <label>Recherche<input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Culture, parcelle…"></label>
        <label>Catégorie<select name="categorie"><option value="">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c->getId() ?>" <?= $filtreCategorie === (int) $c->getId() ? 'selected' : '' ?>><?= e($c->getNom()) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Tri<select name="tri">
            <?php foreach (['recent' => 'Plus récentes', 'oldest' => 'Plus anciennes', 'weight' => 'Poids décroissant'] as $cle => $libelle): ?>
                <option value="<?= $cle ?>" <?= $tri === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
            <?php endforeach; ?>
        </select></label>
        <button>Appliquer</button>
    </form>
    <div class="section-title"><h2><?= count($recoltes) ?> récolte<?= count($recoltes) > 1 ? 's' : '' ?></h2>
        <?php if ($recherche !== '' || $filtreCategorie || $tri !== 'recent'): ?><a href="<?= e(url('registre')) ?>">Réinitialiser les filtres</a><?php endif; ?></div>
    <?php endif; ?>

    <?php if ($recoltes): ?>
        <div class="scroll" role="region" aria-label="Tableau des récoltes" tabindex="0"><table>
            <thead><tr><th scope="col">Culture</th><th scope="col">Parcelle</th><th scope="col">Catégorie</th><th scope="col">Date</th><th scope="col">Poids</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($recoltes as $r): ?>
                <tr>
                    <td><a href="<?= e(url('fiche', ['id' => $r->getId()])) ?>"><strong><?= e($r->getCulture()) ?></strong></a></td>
                    <td><?= e($r->getParcelle()) ?></td>
                    <td><span class="tag"><?= e($r->getNomCategorie()) ?></span></td>
                    <td><?= e(dateFr($r->getDateRecolte())) ?></td>
                    <td><?= e(kg($r->getPoids())) ?></td>
                    <td class="actions-cell"><a href="<?= e(url('recolte', ['id' => $r->getId()])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php elseif ($total): ?>
        <p class="empty">Aucune récolte ne correspond à ces critères.</p>
    <?php elseif ($categories): ?>
        <p class="empty">Votre registre est vide. Ajoutez votre première récolte pour suivre vos quantités.</p>
    <?php else: ?>
        <p>Créez une catégorie pour pouvoir enregistrer votre première récolte.</p>
        <a class="button" href="<?= e(url('categorie')) ?>">Créer une catégorie</a>
    <?php endif; ?>
</section>
