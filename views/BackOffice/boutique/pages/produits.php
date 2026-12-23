<?php
// Modération des offres. Variable reçue : $produits
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2>Offres &amp; produits</h2> <!-- titre de section -->
        <p class="muted">Publier, masquer ou supprimer les offres des fermes</p> <!-- texte secondaire -->
    </div>
</div>

<section class="card"> <!-- section « card » -->
    <div class="card-head"><h2><?php echo count($produits); ?> offre(s)</h2></div> <!-- bloc « card-head » -->
    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr><th>Produit</th><th>Vendeur</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Visibilité</th><th>Actions</th></tr> <!-- une ligne -->
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php foreach ($produits as $p): ?> <!-- boucle : un passage par élément de $produits -->
                    <tr class="<?php echo $p['actif'] ? '' : 'off'; ?>"> <!-- une ligne -->
                        <td><div class="cell-prod"><img src="<?php echo IMG_URL . e($p['image']); ?>" alt=""><div><strong><?php echo e($p['nom']); ?></strong><?php if ($p['bio']): ?> <span class="badge badge-ok">BIO</span><?php endif; ?></div></div></td> <!-- cellule -->
                        <td><?php echo e($p['ferme']); ?></td> <!-- cellule -->
                        <td><?php echo e($p['categorie']); ?></td> <!-- cellule -->
                        <td><?php echo prix($p['prix']); ?> / <?php echo e($p['unite']); ?></td> <!-- cellule -->
                        <td><?php echo $p['stock'] > 0 ? (int) $p['stock'] : '<span class="badge badge-ko">Rupture</span>'; ?></td> <!-- cellule -->
                        <td><?php echo $p['actif'] ? '<span class="badge badge-ok">En ligne</span>' : '<span class="badge badge-wait">Masquée</span>'; ?></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <div class="actions"> <!-- bloc « actions » -->
                                <a href="<?php echo FO_URL; ?>produit.php?id=<?php echo (int) $p['idProduit']; ?>" target="_blank" class="btn btn-ghost btn-icon" aria-label="Voir sur le site"><?php echo icon('eye', 16); ?></a> <!-- lien -->
                                <!-- publier / masquer (POST + CSRF) -->
                                <form method="post" action="<?php echo url('produit-basculer'); ?>"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                    <input type="hidden" name="idProduit" value="<?php echo (int) $p['idProduit']; ?>"> <!-- champ caché -->
                                    <button class="btn btn-ghost btn-icon" aria-label="<?php echo $p['actif'] ? 'Masquer' : 'Publier'; ?> l'offre" title="<?php echo $p['actif'] ? 'Masquer' : 'Publier'; ?>"><?php echo icon($p['actif'] ? 'eye-off' : 'check', 16); ?></button> <!-- bouton -->
                                </form> <!-- fin de form -->
                                <!-- suppression (confirmation JS + POST + CSRF) -->
                                <form method="post" action="<?php echo url('produit-supprimer'); ?>" data-confirm="Supprimer « <?php echo e($p['nom']); ?> » et tout son historique de ventes ?"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                    <input type="hidden" name="idProduit" value="<?php echo (int) $p['idProduit']; ?>"> <!-- champ caché -->
                                    <button class="btn btn-danger btn-icon" aria-label="Supprimer l'offre"><?php echo icon('trash', 16); ?></button> <!-- bouton -->
                                </form> <!-- fin de form -->
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
