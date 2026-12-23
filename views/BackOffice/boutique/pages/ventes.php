<?php
// Liste des ventes (READ). Variables : $ventes, $total, $statut, $idVendeur, $vendeurs, $stats, $statuts
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2>Gestion des ventes</h2> <!-- titre de section -->
        <p class="muted">Chaque vente est une ligne d'une commande (jointure vente → commande)</p> <!-- texte secondaire -->
    </div>
    <a href="<?php echo url('ventes-export', ['statut' => $statut, 'vendeur' => $idVendeur]); ?>" class="btn btn-ghost"><?php echo icon('receipt', 16); ?> Exporter (Excel)</a> <!-- fonctionnalité avancée : télécharge les ventes affichées -->
    <a href="<?php echo url('vente-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 16); ?> Nouvelle vente</a> <!-- lien -->
</div>

<!-- chiffres clés -->
<div class="kpis"> <!-- bloc « kpis » -->
    <div class="kpi"><span class="ic"><?php echo icon('receipt', 24); ?></span><div><strong><?php echo (int) $stats['nbVentes']; ?></strong><span>Ventes valides</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('package', 24); ?></span><div><strong><?php echo (int) $stats['articles']; ?></strong><span>Articles vendus</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('user', 24); ?></span><div><strong><?php echo (int) $stats['nbVendeurs']; ?></strong><span>Vendeurs inscrits</span></div></div> <!-- bloc « kpi » -->
    <div class="kpi"><span class="ic"><?php echo icon('clock', 24); ?></span><div><strong><?php echo (int) $stats['aTraiter']; ?></strong><span>Ventes en attente</span></div></div> <!-- bloc « kpi » -->
</div>

<section class="card"> <!-- section « card » -->
    <div class="card-head"> <!-- bloc « card-head » -->
        <h2><?php echo count($ventes); ?> vente(s) · <?php echo prix($total); ?></h2> <!-- titre de section -->
        <!-- filtres (GET) : envoi automatique au changement grâce à data-autosubmit (admin.js) -->
        <form class="filters" method="get" action="index.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <input type="hidden" name="page" value="ventes"> <!-- champ caché -->
            <label for="statut" class="sr-only">Statut</label> <!-- étiquette du champ -->
            <select name="statut" id="statut" data-autosubmit> <!-- liste déroulante -->
                <option value="">Tous les statuts</option> <!-- choix de la liste -->
                <?php foreach ($statuts as $s): ?> <!-- boucle : un passage par élément de $statuts -->
                    <option <?php echo $statut === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </select>
            <label for="vendeur" class="sr-only">Vendeur</label> <!-- étiquette du champ -->
            <select name="vendeur" id="vendeur" data-autosubmit> <!-- liste déroulante -->
                <option value="">Tous les vendeurs</option> <!-- choix de la liste -->
                <?php foreach ($vendeurs as $v): ?> <!-- boucle : un passage par élément de $vendeurs -->
                    <option value="<?php echo (int) $v['idVendeur']; ?>" <?php echo $idVendeur == $v['idVendeur'] ? 'selected' : ''; ?>><?php echo e($v['ferme']); ?></option> <!-- choix de la liste -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </select>
            <?php if ($statut || $idVendeur): ?><a href="<?php echo url('ventes'); ?>" class="btn btn-ghost">Réinitialiser</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </form> <!-- fin de form -->
    </div>

    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr><th>ID</th><th>Produit</th><th>Vendeur</th><th>Commande</th><th>Date</th><th>Qté</th><th>Montant</th><th>Statut</th><th>Actions</th></tr> <!-- une ligne -->
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php if (!$ventes): ?><tr><td colspan="9" class="empty-row">Aucune vente trouvée.</td></tr><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                <?php foreach ($ventes as $v): ?> <!-- boucle : un passage par élément de $ventes -->
                    <tr class="<?php echo $v['statutVente'] === 'Annulée' ? 'off' : ''; ?>"> <!-- une ligne -->
                        <td>V<?php echo str_pad((string) $v['idVente'], 3, '0', STR_PAD_LEFT); ?></td> <!-- cellule -->
                        <td><div class="cell-prod"><img src="<?php echo IMG_URL . e($v['image']); ?>" alt=""><?php echo e($v['nom']); ?></div></td> <!-- cellule -->
                        <td><?php echo e($v['ferme']); ?></td> <!-- cellule -->
                        <td><a href="<?php echo url('commande-voir', ['id' => $v['idCommande']]); ?>"><?php echo e($v['reference']); ?></a><br><span class="muted"><?php echo e($v['nomClient']); ?></span></td> <!-- cellule -->
                        <td><?php echo date('d/m/Y', strtotime($v['dateVente'])); ?></td> <!-- cellule -->
                        <td><?php echo (int) $v['quantite']; ?></td> <!-- cellule -->
                        <td><strong><?php echo prix($v['montant']); ?></strong></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <?php if ($v['statutVente'] === 'Annulée'): ?> <!-- affiché seulement si la condition est vraie -->
                                <?php echo badgeStatut('Annulée'); ?> <!-- valeur affichée par PHP -->
                            <?php else: ?> <!-- sinon -->
                                <!-- changement rapide du statut (POST + CSRF) ; "Annulée" demande une confirmation -->
                                <form method="post" action="<?php echo url('vente-statut'); ?>"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                    <input type="hidden" name="idVente" value="<?php echo (int) $v['idVente']; ?>"> <!-- champ caché -->
                                    <input type="hidden" name="filtreStatut" value="<?php echo e($statut); ?>">
                                    <input type="hidden" name="filtreVendeur" value="<?php echo e($idVendeur); ?>">
                                    <label class="sr-only" for="s<?php echo (int) $v['idVente']; ?>">Statut</label> <!-- étiquette du champ -->
                                    <select name="statut" id="s<?php echo (int) $v['idVente']; ?>" data-autosubmit data-initial="<?php echo e($v['statutVente']); ?>" data-confirm-value="Annulée" data-confirm-msg="Annuler cette vente ? Le stock sera restauré."> <!-- liste déroulante -->
                                        <?php foreach ($statuts as $s): ?> <!-- boucle : un passage par élément de $statuts -->
                                            <option <?php echo $v['statutVente'] === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                                        <?php endforeach; ?> <!-- fin de la boucle -->
                                    </select>
                                </form> <!-- fin de form -->
                            <?php endif; ?> <!-- fin de la condition -->
                        </td>
                        <td> <!-- cellule -->
                            <div class="actions"> <!-- bloc « actions » -->
                                <?php if ($v['statutVente'] !== 'Annulée'): ?> <!-- affiché seulement si la condition est vraie -->
                                    <a href="<?php echo url('vente-modifier', ['id' => $v['idVente']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier la vente" title="Modifier"><?php echo icon('edit', 16); ?></a> <!-- lien -->
                                <?php endif; ?> <!-- fin de la condition -->
                                <form method="post" action="<?php echo url('vente-supprimer'); ?>" data-confirm="Supprimer définitivement cette vente ?"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                    <input type="hidden" name="idVente" value="<?php echo (int) $v['idVente']; ?>"> <!-- champ caché -->
                                    <input type="hidden" name="filtreStatut" value="<?php echo e($statut); ?>">
                                    <input type="hidden" name="filtreVendeur" value="<?php echo e($idVendeur); ?>">
                                    <button class="btn btn-danger btn-icon" aria-label="Supprimer la vente" title="Supprimer"><?php echo icon('trash', 16); ?></button> <!-- bouton -->
                                </form> <!-- fin de form -->
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
