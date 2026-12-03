<?php $retour = http_build_query(array_diff_key($_GET, ['page' => ''])); ?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper">
    <div>
        <h1>Produits</h1>
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Produits</span></nav>
    </div>
    <a href="<?php echo url('produit-ajouter', $filtres['categorie'] ? ['categorie' => $filtres['categorie']] : []); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouveau produit</a>
</div>

<section class="card">
    <div class="card-head">
        <h2><?php echo count($produits); ?> produit(s)</h2>
        <form class="filters" method="get" action="index.php">
            <input type="hidden" name="page" value="produits">
            <label for="q" class="sr-only">Rechercher</label>
            <input type="search" id="q" name="q" placeholder="Nom, région..." value="<?php echo e($filtres['q']); ?>">
            <label for="categorie" class="sr-only">Catégorie</label>
            <select name="categorie" id="categorie" data-autosubmit>
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo $c['idCategorie']; ?>" <?php echo $filtres['categorie'] == $c['idCategorie'] ? 'selected' : ''; ?>><?php echo e($c['nom']); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="visibilite" class="sr-only">Visibilité</label>
            <select name="visibilite" id="visibilite" data-autosubmit>
                <option value="">Tous</option>
                <option value="masques" <?php echo $filtres['visibilite'] === 'masques' ? 'selected' : ''; ?>>Masqués seulement</option>
            </select>
            <label for="tri" class="sr-only">Trier</label>
            <select name="tri" id="tri" data-autosubmit>
                <option value="recent" <?php echo $filtres['tri'] === 'recent' ? 'selected' : ''; ?>>Plus récents</option>
                <option value="nom" <?php echo $filtres['tri'] === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option>
                <option value="prix-asc" <?php echo $filtres['tri'] === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option>
                <option value="stock" <?php echo $filtres['tri'] === 'stock' ? 'selected' : ''; ?>>Stock le plus bas</option>
            </select>
            <button type="submit" class="btn btn-ghost"><?php echo icon('search', 16); ?></button>
            <?php if ($filtres['q'] || $filtres['categorie'] || $filtres['visibilite']): ?><a href="<?php echo url('produits'); ?>" class="btn btn-ghost">Effacer</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Origine</th><th>Saison</th><th>Site</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (!$produits): ?>
                    <tr><td colspan="8" class="empty-row">Aucun produit trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($produits as $p): ?>
                    <tr class="<?php echo $p['visible'] ? '' : 'off'; ?>">
                        <td>
                            <div class="cell-prod">
                                <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="">
                                <div><strong><?php echo e($p['nom']); ?></strong><?php if ($p['bio']): ?> <span class="badge badge-ok">BIO</span><?php endif; ?></div>
                            </div>
                        </td>
                        <td><span class="cat-pill" style="--cat: <?php echo e($p['couleur']); ?>"><?php echo e($p['nomCategorie']); ?></span></td>
                        <td><strong><?php echo prix($p['prix']); ?></strong><br><span class="muted">/ <?php echo e($p['unite']); ?></span></td>
                        <td>
                            <?php if ($p['stock'] == 0): ?><span class="badge badge-ko">Rupture</span>
                            <?php elseif ($p['stock'] <= 10): ?><span class="badge badge-wait"><?php echo (int) $p['stock']; ?></span>
                            <?php else: echo (int) $p['stock']; endif; ?>
                        </td>
                        <td><?php echo e($p['origine']); ?></td>
                        <td><span class="muted"><?php echo nomMois($p['moisDebut'], true); ?> → <?php echo nomMois($p['moisFin'], true); ?></span></td>
                        <td><?php echo $p['visible'] ? '<span class="badge badge-ok">Visible</span>' : '<span class="badge badge-wait">Masqué</span>'; ?></td>
                        <td>
                            <div class="actions">
                                <form method="post" action="<?php echo url('produit-visibilite'); ?>">
                                    <input type="hidden" name="id" value="<?php echo $p['idProduit']; ?>">
                                    <input type="hidden" name="retour" value="<?php echo e($retour); ?>">
                                    <button type="submit" class="btn btn-ghost btn-icon" aria-label="<?php echo $p['visible'] ? 'Masquer' : 'Afficher'; ?> <?php echo e($p['nom']); ?>" title="<?php echo $p['visible'] ? 'Masquer du site' : 'Afficher sur le site'; ?>"><?php echo icon($p['visible'] ? 'eye-off' : 'eye', 16); ?></button>
                                </form>
                                <a href="<?php echo url('produit-modifier', ['id' => $p['idProduit']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier <?php echo e($p['nom']); ?>" title="Modifier"><?php echo icon('edit', 16); ?></a>
                                <form method="post" action="<?php echo url('produit-supprimer'); ?>" data-confirm="Supprimer définitivement « <?php echo e($p['nom']); ?> » ?">
                                    <input type="hidden" name="id" value="<?php echo $p['idProduit']; ?>">
                                    <input type="hidden" name="retour" value="<?php echo e($retour); ?>">
                                    <button type="submit" class="btn btn-danger btn-icon" aria-label="Supprimer <?php echo e($p['nom']); ?>" title="Supprimer"><?php echo icon('trash', 16); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
