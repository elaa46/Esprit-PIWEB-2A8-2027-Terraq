<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper">
    <div>
        <h1>Tableau de bord</h1>
        <p class="muted">Vue d'ensemble du catalogue TERRAQ</p>
    </div>
    <div class="actions">
        <a href="<?php echo url('categorie-ajouter'); ?>" class="btn btn-ghost"><?php echo icon('plus', 18); ?> Catégorie</a>
        <a href="<?php echo url('produit-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Produit</a>
    </div>
</div>

<!-- ========== Chiffres clés ========== -->
<div class="kpis">
    <a href="<?php echo url('categories'); ?>" class="kpi"><span class="ic"><?php echo icon('grid', 24); ?></span><div><strong><?php echo count($categories); ?></strong><span>Catégories</span></div></a>
    <a href="<?php echo url('produits'); ?>" class="kpi"><span class="ic"><?php echo icon('basket', 24); ?></span><div><strong><?php echo (int) $stats['total']; ?></strong><span><?php echo (int) $stats['visibles']; ?> visibles sur le site</span></div></a>
    <div class="kpi"><span class="ic"><?php echo icon('chart', 24); ?></span><div><strong><?php echo prix($stats['valeurStock']); ?></strong><span>Valeur du stock · prix moyen <?php echo prix($stats['prixMoyen']); ?></span></div></div>
    <a href="<?php echo url('produits', ['tri' => 'stock']); ?>" class="kpi"><span class="ic"><?php echo icon('clock', 24); ?></span><div><strong><?php echo (int) $stats['ruptures']; ?></strong><span>Rupture(s) de stock</span></div></a>
</div>

<div class="grid-2">
    <!-- Produits par catégorie : barres colorées en CSS -->
    <section class="card">
        <div class="card-head"><h2>Produits par catégorie</h2><a href="<?php echo url('categories'); ?>" class="btn btn-ghost btn-sm">Gérer</a></div>
        <?php foreach ($categories as $c): ?>
            <div class="hbar" style="--cat: <?php echo e($c['couleur']); ?>">
                <div class="hbar-top">
                    <span><span class="dot"></span><?php echo e($c['nom']); ?></span>
                    <strong><?php echo (int) $c['nbProduits']; ?></strong>
                </div>
                <div class="hbar-track"><span style="width: <?php echo round($c['nbProduits'] / $maxParCat * 100); ?>%"></span></div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Anneau : part des produits bio / de saison (conic-gradient) -->
    <section class="card">
        <div class="card-head"><h2>Le catalogue en bref</h2></div>
        <?php
        $total = max(1, (int) $stats['total']);
        $pBio = round($stats['bio'] / $total * 100);
        $pSaison = round($nbSaison / $total * 100);
        ?>
        <div class="rings">
            <div class="ring" style="--p: <?php echo $pBio; ?>; --c: var(--vert-700)">
                <strong><?php echo $pBio; ?>%</strong><span>bio</span>
            </div>
            <div class="ring" style="--p: <?php echo $pSaison; ?>; --c: var(--or)">
                <strong><?php echo $pSaison; ?>%</strong><span>de saison</span>
            </div>
        </div>
        <p class="muted center"><?php echo (int) $stats['bio']; ?> produits bio · <?php echo $nbSaison; ?> produits de saison en <?php echo mb_strtolower(nomMois(date('n'))); ?></p>
    </section>
</div>

<div class="grid-2">
    <section class="card">
        <div class="card-head"><h2>Derniers produits ajoutés</h2><a href="<?php echo url('produits'); ?>" class="btn btn-ghost btn-sm">Tout voir</a></div>
        <?php foreach ($derniers as $p): ?>
            <div class="list-item">
                <div class="cell-prod">
                    <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="">
                    <div><strong><?php echo e($p['nom']); ?></strong><br><span class="cat-pill" style="--cat: <?php echo e($p['couleur']); ?>"><?php echo e($p['nomCategorie']); ?></span></div>
                </div>
                <div class="right"><strong><?php echo prix($p['prix']); ?></strong><br><span class="muted"><?php echo date('d/m/Y', strtotime($p['dateAjout'])); ?></span></div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <div class="card-head"><h2>Stock faible (≤ 10)</h2></div>
        <?php if (!$stockFaible): ?><p class="muted">Tous les stocks sont suffisants.</p><?php endif; ?>
        <?php foreach ($stockFaible as $p): ?>
            <div class="list-item">
                <div class="cell-prod">
                    <img src="<?php echo IMG_URL . e($p['image']); ?>" alt="">
                    <div><strong><?php echo e($p['nom']); ?></strong><br><span class="muted"><?php echo e($p['nomCategorie']); ?></span></div>
                </div>
                <div class="right">
                    <span class="badge <?php echo $p['stock'] == 0 ? 'badge-ko' : 'badge-wait'; ?>"><?php echo $p['stock'] == 0 ? 'Rupture' : $p['stock'] . ' ' . e($p['unite']); ?></span>
                    <a href="<?php echo url('produit-modifier', ['id' => $p['idProduit']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier <?php echo e($p['nom']); ?>"><?php echo icon('edit', 16); ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
</div>
