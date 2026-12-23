<?php
// Liste des commandes (READ). Variables : $commandes, $stats, $statut, $recherche, $statuts
$icones = ['En attente' => 'clock', 'Expédiée' => 'truck', 'Livrée' => 'check', 'Annulée' => 'x']; // une icône par statut
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2>Gestion E-Commerce</h2> <!-- titre de section -->
        <p class="muted">Suivi et traitement des commandes en ligne</p> <!-- texte secondaire -->
    </div>
    <a href="<?php echo url('commande-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 16); ?> Nouvelle commande</a> <!-- lien -->
</div>

<!-- compteurs par statut (clic = filtre) -->
<div class="kpis"> <!-- bloc « kpis » -->
    <?php foreach ($icones as $s => $ic): ?> <!-- boucle : un passage par élément de $icones -->
        <a href="<?php echo url('commandes', ['statut' => $s]); ?>" class="kpi"> <!-- lien -->
            <span class="ic"><?php echo icon($ic, 24); ?></span> <!-- élément « ic » -->
            <div><strong><?php echo (int) ($stats['parStatut'][$s] ?? 0); ?></strong><span><?php echo e($s); ?></span></div>
        </a>
    <?php endforeach; ?> <!-- fin de la boucle -->
</div>

<section class="card"> <!-- section « card » -->
    <div class="card-head"> <!-- bloc « card-head » -->
        <h2><?php echo count($commandes); ?> commande(s)</h2> <!-- titre de section -->
        <!-- recherche + filtre statut (GET) -->
        <form class="filters" method="get" action="index.php" role="search"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <input type="hidden" name="page" value="commandes"> <!-- champ caché -->
            <label for="q" class="sr-only">Rechercher</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" value="<?php echo e($recherche); ?>" placeholder="Référence, client, e-mail..."> <!-- champ de recherche -->
            <label for="statut" class="sr-only">Statut</label> <!-- étiquette du champ -->
            <select name="statut" id="statut" data-autosubmit> <!-- liste déroulante -->
                <option value="">Tous les statuts</option> <!-- choix de la liste -->
                <?php foreach ($statuts as $s): ?> <!-- boucle : un passage par élément de $statuts -->
                    <option <?php echo $statut === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </select>
            <button class="btn btn-ghost" type="submit"><?php echo icon('search', 16); ?></button> <!-- bouton d'envoi -->
            <?php if ($statut || $recherche): ?><a href="<?php echo url('commandes'); ?>" class="btn btn-ghost">Réinitialiser</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </form> <!-- fin de form -->
    </div>

    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr><th>Réf.</th><th>Client</th><th>Ville</th><th>Date</th><th>Articles</th><th>Paiement</th><th>Total</th><th>Statut</th><th>Actions</th></tr> <!-- une ligne -->
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php if (!$commandes): ?><tr><td colspan="9" class="empty-row">Aucune commande.</td></tr><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                <?php foreach ($commandes as $c): ?> <!-- boucle : un passage par élément de $commandes -->
                    <tr class="<?php echo $c['statutCommande'] === 'Annulée' ? 'off' : ''; ?>"> <!-- une ligne -->
                        <td><a href="<?php echo url('commande-voir', ['id' => $c['idCommande']]); ?>"><strong><?php echo e($c['reference']); ?></strong></a></td> <!-- cellule -->
                        <td><?php echo e($c['nomClient']); ?><br><span class="muted"><?php echo e($c['emailClient']); ?></span></td> <!-- cellule -->
                        <td><?php echo e($c['ville']); ?></td> <!-- cellule -->
                        <td><?php echo date('d/m/Y H:i', strtotime($c['dateCommande'])); ?></td> <!-- cellule -->
                        <td><?php echo (int) $c['nbArticles']; ?></td> <!-- cellule -->
                        <td><?php echo e($c['modePaiement']); ?></td> <!-- cellule -->
                        <td><strong><?php echo prix($c['total']); ?></strong></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <?php if ($c['statutCommande'] === 'Annulée'): ?> <!-- affiché seulement si la condition est vraie -->
                                <?php echo badgeStatut('Annulée'); ?> <!-- valeur affichée par PHP -->
                            <?php else: ?> <!-- sinon -->
                                <!-- changement de statut : ventes et stock suivent (ECommerceController::changerStatut) -->
                                <form method="post" action="<?php echo url('commande-statut'); ?>"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                    <input type="hidden" name="idCommande" value="<?php echo (int) $c['idCommande']; ?>"> <!-- champ caché -->
                                    <label class="sr-only" for="c<?php echo (int) $c['idCommande']; ?>">Statut</label> <!-- étiquette du champ -->
                                    <select name="statut" id="c<?php echo (int) $c['idCommande']; ?>" data-autosubmit data-initial="<?php echo e($c['statutCommande']); ?>" data-confirm-value="Annulée" data-confirm-msg="Annuler la commande ? Le stock sera restauré."> <!-- liste déroulante -->
                                        <?php foreach ($statuts as $s): ?> <!-- boucle : un passage par élément de $statuts -->
                                            <option <?php echo $c['statutCommande'] === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                                        <?php endforeach; ?> <!-- fin de la boucle -->
                                    </select>
                                </form> <!-- fin de form -->
                            <?php endif; ?> <!-- fin de la condition -->
                        </td>
                        <td> <!-- cellule -->
                            <div class="actions"> <!-- bloc « actions » -->
                                <a href="<?php echo url('commande-voir', ['id' => $c['idCommande']]); ?>" class="btn btn-ghost btn-icon" aria-label="Voir le détail" title="Détail"><?php echo icon('eye', 16); ?></a> <!-- lien -->
                                <a href="<?php echo url('commande-modifier', ['id' => $c['idCommande']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier" title="Modifier"><?php echo icon('edit', 16); ?></a> <!-- lien -->
                                <form method="post" action="<?php echo url('commande-supprimer'); ?>" data-confirm="Supprimer définitivement la commande <?php echo e($c['reference']); ?> et ses ventes ?"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                    <input type="hidden" name="idCommande" value="<?php echo (int) $c['idCommande']; ?>"> <!-- champ caché -->
                                    <button class="btn btn-danger btn-icon" aria-label="Supprimer la commande" title="Supprimer"><?php echo icon('trash', 16); ?></button> <!-- bouton -->
                                </form> <!-- fin de form -->
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
