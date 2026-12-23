<div class="title-wrapper">
    <div>
        <h1>Journal des connexions</h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Journal</span></nav> <!-- navigation -->
    </div>
</div>

<div class="kpis three"> <!-- bloc « kpis » -->
    <div class="kpi"><span class="ic"><?php echo icon('check', 24); ?></span><div><strong><?php echo $stats['reussies24h']; ?></strong><span>Connexions réussies (24 h)</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('alert', 24); ?></span><div><strong><?php echo $stats['echecs24h']; ?></strong><span>Échecs (24 h)</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('clock', 24); ?></span><div><strong><?php echo $stats['total']; ?></strong><span>Lignes dans le journal</span></div></div> <!-- bloc « kpi » -->
</div>

<section class="card"> <!-- section « card » -->
    <div class="card-head"> <!-- bloc « card-head » -->
        <h2><?php echo count($lignes); ?> tentative(s)</h2> <!-- titre de section -->
        <form class="filters" method="get" action="index.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <input type="hidden" name="page" value="journal"> <!-- champ caché -->
            <label for="q" class="sr-only">E-mail</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" placeholder="E-mail..." value="<?php echo e($filtres['q']); ?>"> <!-- champ de recherche -->
            <label for="resultat" class="sr-only">Résultat</label> <!-- étiquette du champ -->
            <select name="resultat" id="resultat" data-autosubmit> <!-- liste déroulante -->
                <option value="">Toutes</option> <!-- choix de la liste -->
                <option value="succes" <?php echo $filtres['resultat'] === 'succes' ? 'selected' : ''; ?>>Réussies</option> <!-- choix de la liste -->
                <option value="echec" <?php echo $filtres['resultat'] === 'echec' ? 'selected' : ''; ?>>Échouées</option> <!-- choix de la liste -->
            </select>
            <button type="submit" class="btn btn-ghost" aria-label="Filtrer"><?php echo icon('search', 16); ?></button> <!-- bouton d'envoi -->
            <?php if ($filtres['q'] || $filtres['resultat']): ?><a href="<?php echo url('journal'); ?>" class="btn btn-ghost">Effacer</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </form> <!-- fin de form -->
    </div>

    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Résultat</th><th>Motif</th><th>Navigateur</th><th>Adresse IP</th></tr></thead> <!-- en-tête du tableau -->
            <tbody> <!-- lignes du tableau -->
                <?php if (!$lignes): ?><tr><td colspan="6" class="empty-row">Aucune tentative trouvée.</td></tr><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                <?php foreach ($lignes as $l): ?> <!-- boucle : un passage par élément de $lignes -->
                    <tr> <!-- une ligne -->
                        <td><?php echo date('d/m/Y H:i', strtotime($l['dateConnexion'])); ?><br><span class="muted"><?php echo ilYa($l['dateConnexion']); ?></span></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <?php if ($l['idUtilisateur']): ?> <!-- affiché seulement si la condition est vraie -->
                                <a href="<?php echo url('utilisateur-voir', ['id' => $l['idUtilisateur']]); ?>"><strong><?php echo e($l['prenom'] . ' ' . $l['nom']); ?></strong></a><br> <!-- lien -->
                            <?php endif; ?> <!-- fin de la condition -->
                            <span class="muted"><?php echo e($l['email']); ?></span> <!-- élément « muted » -->
                        </td>
                        <td><?php echo $l['succes'] ? '<span class="badge badge-ok">Réussie</span>' : '<span class="badge badge-ko">Échec</span>'; ?></td> <!-- cellule -->
                        <td><?php echo e($l['motif']); ?></td> <!-- cellule -->
                        <td><?php echo e($l['navigateur']); ?></td> <!-- cellule -->
                        <td><code><?php echo e($l['ip']); ?></code></td> <!-- cellule -->
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
