<?php
// Tableau de bord. Variables reçues de DashboardBoutiqueController :
// $statsCmd, $statsVente, $parJour, $parCategorie, $top, $dernieres, $maxJour, $maxCat
$joursFr = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];         // noms courts des jours (date('w') : 0 = dimanche)
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2>Tableau de bord</h2> <!-- titre de section -->
        <p class="muted">Vue d'ensemble des ventes et des commandes</p> <!-- texte secondaire -->
    </div>
    <div class="title-actions"> <!-- bloc « title-actions » -->
        <a href="<?php echo url('commande-ajouter'); ?>" class="btn btn-ghost"><?php echo icon('plus', 16); ?> Commande</a> <!-- lien -->
        <a href="<?php echo url('vente-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 16); ?> Vente</a> <!-- lien -->
    </div>
</div>

<!-- 4 chiffres clés -->
<div class="kpis"> <!-- bloc « kpis » -->
    <div class="kpi"><span class="ic"><?php echo icon('chart', 24); ?></span><div><strong><?php echo prix($statsCmd['chiffre']); ?></strong><span>Chiffre d'affaires</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('receipt', 24); ?></span><div><strong><?php echo (int) $statsCmd['nbCommandes']; ?></strong><span>Commandes · panier moyen <?php echo prix($statsCmd['panierMoyen']); ?></span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('package', 24); ?></span><div><strong><?php echo (int) $statsVente['articles']; ?></strong><span>Articles vendus · <?php echo (int) $statsVente['nbVendeurs']; ?> vendeurs</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('clock', 24); ?></span><div><strong><?php echo (int) $statsCmd['enAttente']; ?></strong><span>Commandes en attente · <?php echo (int) $statsVente['ruptures']; ?> rupture(s)</span></div></div> <!-- bloc « kpi » -->
</div>

<div class="grid-2"> <!-- bloc « grid-2 » -->
    <!-- graphique en colonnes : hauteur = chiffre du jour / chiffre max -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Chiffre d'affaires · 7 derniers jours</h2></div> <!-- bloc « card-head » -->
        <div class="chart" role="img" aria-label="Graphique du chiffre d'affaires par jour"> <!-- bloc « chart » -->
            <?php foreach ($parJour as $j): ?> <!-- boucle : un passage par élément de $parJour -->
                <div class="col"> <!-- bloc « col » -->
                    <span class="val"><?php echo $j['chiffre'] > 0 ? round($j['chiffre']) : ''; ?></span> <!-- élément « val » -->
                    <span class="bar" style="height: <?php echo max(2, round($j['chiffre'] / $maxJour * 100)); ?>%" title="<?php echo prix($j['chiffre']); ?>"></span> <!-- élément « bar » -->
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>
        <div class="chart-labels"> <!-- bloc « chart-labels » -->
            <?php foreach ($parJour as $j): ?> <!-- boucle : un passage par élément de $parJour -->
                <span><?php echo $joursFr[date('w', strtotime($j['jour']))] . ' ' . date('d', strtotime($j['jour'])); ?></span>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>
    </section> <!-- fin de section -->

    <!-- barres horizontales : chiffre par catégorie -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Ventes par catégorie</h2></div> <!-- bloc « card-head » -->
        <?php if (!$parCategorie): ?><p class="muted">Aucune vente.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php foreach ($parCategorie as $c): ?> <!-- boucle : un passage par élément de $parCategorie -->
            <div class="hbar"> <!-- bloc « hbar » -->
                <div class="hbar-top"><span><?php echo e($c['categorie']); ?></span><strong><?php echo prix($c['chiffre']); ?></strong></div> <!-- bloc « hbar-top » -->
                <div class="hbar-track"><span style="width: <?php echo round($c['chiffre'] / $maxCat * 100); ?>%"></span></div> <!-- bloc « hbar-track » -->
            </div>
        <?php endforeach; ?> <!-- fin de la boucle -->
    </section> <!-- fin de section -->
</div>

<div class="grid-2"> <!-- bloc « grid-2 » -->
    <!-- dernières commandes -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Dernières commandes</h2><a href="<?php echo url('commandes'); ?>" class="btn btn-ghost">Tout voir</a></div> <!-- bloc « card-head » -->
        <div class="table-wrap"> <!-- bloc « table-wrap » -->
            <table> <!-- tableau -->
                <thead><tr><th>Réf.</th><th>Client</th><th>Date</th><th>Total</th><th>Statut</th></tr></thead> <!-- en-tête du tableau -->
                <tbody> <!-- lignes du tableau -->
                    <?php foreach ($dernieres as $c): ?> <!-- boucle : un passage par élément de $dernieres -->
                        <tr> <!-- une ligne -->
                            <td><a href="<?php echo url('commande-voir', ['id' => $c['idCommande']]); ?>"><strong><?php echo e($c['reference']); ?></strong></a></td> <!-- cellule -->
                            <td><?php echo e($c['nomClient']); ?></td> <!-- cellule -->
                            <td><?php echo date('d/m/Y', strtotime($c['dateCommande'])); ?></td> <!-- cellule -->
                            <td><?php echo prix($c['total']); ?></td> <!-- cellule -->
                            <td><?php echo badgeStatut($c['statutCommande']); ?></td> <!-- cellule -->
                        </tr>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </tbody>
            </table> <!-- fin de table -->
        </div>
    </section> <!-- fin de section -->

    <!-- top produits (règle métier avancée : classement des ventes) -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Top produits</h2><a href="<?php echo FO_URL; ?>meilleures-ventes.php" target="_blank" class="btn btn-ghost">Classement</a></div> <!-- bloc « card-head » -->
        <?php foreach ($top as $p): ?> <!-- boucle : un passage par élément de $top -->
            <div class="list-item"> <!-- bloc « list-item » -->
                <div class="cell-prod"> <!-- bloc « cell-prod » -->
                    <img src="<?php echo IMG_URL . e($p['image']); ?>" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
                    <div><strong><?php echo e($p['nom']); ?></strong><br><span class="muted"><?php echo e($p['ferme']); ?></span></div>
                </div>
                <div class="right"><strong><?php echo (int) $p['totalVendu']; ?></strong> <span class="muted"><?php echo e($p['unite']); ?></span><br><span class="muted"><?php echo prix($p['chiffre']); ?></span></div> <!-- bloc « right » -->
            </div>
        <?php endforeach; ?> <!-- fin de la boucle -->
    </section> <!-- fin de section -->
</div>
