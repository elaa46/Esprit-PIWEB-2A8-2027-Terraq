<?php /* pages/categories.php : liste des catégories avec leur nombre de récoltes */ ?>
<div class="page-heading">
    <div><h1>Catégories de récolte</h1><p>Regroupez vos cultures pour retrouver leurs récoltes dans le registre.</p></div>
    <a class="button" href="<?= e(url('categorie')) ?>">Ajouter une catégorie</a>
</div>
<?php if (!$categories): ?>
    <p class="empty">Aucune catégorie pour le moment. Vous pouvez commencer par « Fruits », « Légumes » ou « Céréales ».</p>
<?php else: ?>
<div class="category-grid">
    <?php foreach ($categories as $c): $n = $c->getNbRecoltes(); ?>
        <section class="cat-card"><h2><?= e($c->getNom()) ?></h2><p class="muted"><?= $n ?> récolte<?= $n > 1 ? 's' : '' ?></p>
            <?php if ($n): ?><a href="<?= e(url('registre', ['categorie' => $c->getId()])) ?>">Voir les récoltes</a><?php endif; ?>
            <div class="actions">
                <a class="button secondary" href="<?= e(url('categorie', ['id' => $c->getId()])) ?>">Modifier</a>
                <?php if (!$n): ?>
                    <form method="post" action="<?= e(url('categories')) ?>" data-confirm="Supprimer cette catégorie vide ?">
                        <?= champCsrf() ?>
                        <input type="hidden" name="action" value="supprimerCategorie">
                        <input type="hidden" name="id" value="<?= (int) $c->getId() ?>">
                        <button class="danger">Supprimer</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?php endif; ?>
