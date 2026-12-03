<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper">
    <div>
        <h1>Catégories</h1>
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Catégories</span></nav>
    </div>
    <a href="<?php echo url('categorie-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouvelle catégorie</a>
</div>

<section class="card">
    <div class="card-head">
        <h2><?php echo count($categories); ?> catégorie(s)</h2>
        <form class="filters" method="get" action="index.php">
            <input type="hidden" name="page" value="categories">
            <label for="q" class="sr-only">Rechercher une catégorie</label>
            <input type="search" id="q" name="q" placeholder="Rechercher..." value="<?php echo e($recherche); ?>">
            <button type="submit" class="btn btn-ghost"><?php echo icon('search', 16); ?> Chercher</button>
            <?php if ($recherche): ?><a href="<?php echo url('categories'); ?>" class="btn btn-ghost">Effacer</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Catégorie</th><th>Description</th><th>Couleur</th><th>Produits</th><th>Créée le</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (!$categories): ?>
                    <tr><td colspan="6" class="empty-row">Aucune catégorie trouvée.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><div class="cell-prod"><img src="<?php echo IMG_URL . e($c['image']); ?>" alt=""><strong><?php echo e($c['nom']); ?></strong></div></td>
                        <td class="desc"><?php echo e($c['description']); ?></td>
                        <td><span class="swatch" style="background: <?php echo e($c['couleur']); ?>"></span> <code><?php echo e($c['couleur']); ?></code></td>
                        <td><a href="<?php echo url('produits', ['categorie' => $c['idCategorie']]); ?>" class="cat-pill" style="--cat: <?php echo e($c['couleur']); ?>"><?php echo (int) $c['nbProduits']; ?> produit(s)</a></td>
                        <td><?php echo date('d/m/Y', strtotime($c['dateCreation'])); ?></td>
                        <td>
                            <div class="actions">
                                <a href="<?php echo BASE_URL; ?>/FrontOffice/views/categorie.php?id=<?php echo $c['idCategorie']; ?>" target="_blank" class="btn btn-ghost btn-icon" aria-label="Voir sur le site" title="Voir sur le site"><?php echo icon('eye', 16); ?></a>
                                <a href="<?php echo url('produit-ajouter', ['categorie' => $c['idCategorie']]); ?>" class="btn btn-ghost btn-icon" aria-label="Ajouter un produit dans <?php echo e($c['nom']); ?>" title="Ajouter un produit ici"><?php echo icon('plus', 16); ?></a>
                                <a href="<?php echo url('categorie-modifier', ['id' => $c['idCategorie']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier <?php echo e($c['nom']); ?>" title="Modifier"><?php echo icon('edit', 16); ?></a>
                                <form method="post" action="<?php echo url('categorie-supprimer'); ?>" data-confirm="Supprimer la catégorie « <?php echo e($c['nom']); ?> » ?">
                                    <input type="hidden" name="id" value="<?php echo $c['idCategorie']; ?>">
                                    <button type="submit" class="btn btn-danger btn-icon" aria-label="Supprimer <?php echo e($c['nom']); ?>" title="<?php echo $c['nbProduits'] > 0 ? 'Videz d\'abord la catégorie' : 'Supprimer'; ?>"><?php echo icon('trash', 16); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
