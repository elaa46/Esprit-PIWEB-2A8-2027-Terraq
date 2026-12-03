<?php
// Détail d'une commande et de ses ventes (la jointure en action).
// Variables : $commande, $lignes, $statuts
$annulee = $commande['statutCommande'] === 'Annulée';                // une commande annulée est figée
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2>Commande <?php echo e($commande['reference']); ?> <?php echo badgeStatut($commande['statutCommande']); ?></h2> <!-- titre de section -->
        <p class="muted"><a href="<?php echo url('commandes'); ?>">Commandes</a> / <?php echo e($commande['reference']); ?> · passée le <?php echo date('d/m/Y à H:i', strtotime($commande['dateCommande'])); ?></p> <!-- texte secondaire -->
    </div>
    <div class="title-actions"> <!-- bloc « title-actions » -->
        <a href="<?php echo url('commande-facture', ['id' => $commande['idCommande']]); ?>" class="btn btn-ghost" target="_blank" rel="noopener"><?php echo icon('receipt', 16); ?> Facture PDF</a> <!-- fonctionnalité avancée -->
        <a href="<?php echo url('commande-modifier', ['id' => $commande['idCommande']]); ?>" class="btn btn-ghost"><?php echo icon('edit', 16); ?> Modifier</a> <!-- lien -->
        <?php if (!$annulee): ?> <!-- affiché seulement si la condition est vraie -->
            <a href="<?php echo url('vente-ajouter', ['commande' => $commande['idCommande']]); ?>" class="btn btn-primary"><?php echo icon('plus', 16); ?> Ajouter un produit</a> <!-- lien -->
        <?php endif; ?> <!-- fin de la condition -->
    </div>
</div>

<div class="grid-2"> <!-- bloc « grid-2 » -->
    <!-- client -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Client</h2></div> <!-- bloc « card-head » -->
        <p><strong><?php echo e($commande['nomClient']); ?></strong></p> <!-- paragraphe -->
        <p class="muted"><?php echo icon('mail', 14); ?> <?php echo e($commande['emailClient']); ?> · <?php echo e($commande['telephoneClient']); ?></p> <!-- texte secondaire -->
        <p class="muted"><?php echo icon('pin', 14); ?> <?php echo e($commande['adresseLivraison'] . ', ' . $commande['ville']); ?></p> <!-- texte secondaire -->
        <p class="muted"><?php echo icon('receipt', 14); ?> <?php echo e($commande['modePaiement']); ?></p> <!-- texte secondaire -->
    </section> <!-- fin de section -->

    <!-- statut -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Statut</h2></div> <!-- bloc « card-head » -->
        <?php if ($annulee): ?> <!-- affiché seulement si la condition est vraie -->
            <p class="muted">Cette commande est annulée : elle ne peut plus changer de statut.</p> <!-- texte secondaire -->
        <?php else: ?> <!-- sinon -->
            <form method="post" action="<?php echo url('commande-statut'); ?>" class="filters"> <!-- formulaire envoyé en POST -->
                <?php echo AuthController::champCsrf(); ?> <!-- jeton CSRF -->
                <input type="hidden" name="idCommande" value="<?php echo (int) $commande['idCommande']; ?>"> <!-- champ caché -->
                <input type="hidden" name="depuis" value="detail"> <!-- pour revenir sur cette page -->
                <label for="statut" class="sr-only">Statut</label> <!-- étiquette du champ -->
                <select name="statut" id="statut" data-autosubmit data-initial="<?php echo e($commande['statutCommande']); ?>" data-confirm-value="Annulée" data-confirm-msg="Annuler la commande ? Le stock sera restauré."> <!-- liste déroulante -->
                    <?php foreach ($statuts as $s): ?> <!-- boucle : un passage par élément de $statuts -->
                        <option <?php echo $commande['statutCommande'] === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
            </form> <!-- fin de form -->
            <p class="helper">Confirmer, expédier ou livrer met aussi à jour les ventes. Annuler remet le stock.</p> <!-- paragraphe -->
        <?php endif; ?> <!-- fin de la condition -->
    </section> <!-- fin de section -->
</div>

<!-- ventes de la commande : jointure vente -> produit -> vendeur -->
<section class="card"> <!-- section « card » -->
    <div class="card-head"><h2><?php echo count($lignes); ?> produit(s) dans cette commande</h2></div> <!-- bloc « card-head » -->
    <?php if (!$lignes): ?><p class="muted">Aucun produit pour l'instant.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    <?php foreach ($lignes as $l): ?> <!-- boucle : un passage par élément de $lignes -->
        <div class="list-item"> <!-- bloc « list-item » -->
            <div class="cell-prod"> <!-- bloc « cell-prod » -->
                <img src="<?php echo IMG_URL . e($l['image']); ?>" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
                <div><?php echo e($l['nom']); ?><br><span class="muted"><?php echo e($l['ferme']); ?> · <?php echo (int) $l['quantite']; ?> × <?php echo prix($l['prixUnitaire']); ?></span></div>
            </div>
            <div class="actions"> <!-- bloc « actions » -->
                <?php echo badgeStatut($l['statutVente']); ?> <strong><?php echo prix($l['montant']); ?></strong> <!-- valeur affichée par PHP -->
                <?php if ($l['statutVente'] !== 'Annulée'): ?> <!-- affiché seulement si la condition est vraie -->
                    <a href="<?php echo url('vente-modifier', ['id' => $l['idVente']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier cette ligne"><?php echo icon('edit', 16); ?></a> <!-- lien -->
                <?php endif; ?> <!-- fin de la condition -->
            </div>
        </div>
    <?php endforeach; ?> <!-- fin de la boucle -->
    <p class="totaux">Sous-total : <?php echo prix($commande['sousTotal']); ?> · Livraison : <?php echo prix($commande['fraisLivraison']); ?> · <strong>Total : <?php echo prix($commande['total']); ?></strong></p> <!-- paragraphe -->
</section> <!-- fin de section -->
