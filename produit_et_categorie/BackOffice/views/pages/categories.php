<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1>Catégories</h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Catégories</span></nav> <!-- navigation -->
    </div>
    <a href="<?php echo url('categorie-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouvelle catégorie</a> <!-- lien -->
</div>

<section class="card"> <!-- section « card » -->
    <div class="card-head"> <!-- bloc « card-head » -->
        <h2><?php echo count($categories); ?> catégorie(s)</h2> <!-- titre de section -->
        <form class="filters" method="get" action="index.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <input type="hidden" name="page" value="categories"> <!-- champ caché -->
            <label for="q" class="sr-only">Rechercher une catégorie</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" placeholder="Rechercher..." value="<?php echo e($recherche); ?>"> <!-- champ de recherche -->
            <button type="submit" class="btn btn-ghost"><?php echo icon('search', 16); ?> Chercher</button> <!-- bouton d'envoi -->
            <?php if ($recherche): ?><a href="<?php echo url('categories'); ?>" class="btn btn-ghost">Effacer</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </form> <!-- fin de form -->
    </div>

    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr><th>Catégorie</th><th>Description</th><th>Couleur</th><th>Produits</th><th>Créée le</th><th>Actions</th></tr> <!-- une ligne -->
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php if (!$categories): ?> <!-- affiché seulement si la condition est vraie -->
                    <tr><td colspan="6" class="empty-row">Aucune catégorie trouvée.</td></tr> <!-- une ligne -->
                <?php endif; ?> <!-- fin de la condition -->
                <?php foreach ($categories as $c): ?> <!-- boucle : un passage par élément de $categories -->
                    <tr> <!-- une ligne -->
                        <td><div class="cell-prod"><img src="<?php echo IMG_URL . e($c['image']); ?>" alt=""><strong><?php echo e($c['nom']); ?></strong></div></td> <!-- cellule -->
                        <td class="desc"><?php echo e($c['description']); ?></td> <!-- cellule -->
                        <td><span class="swatch" style="background: <?php echo e($c['couleur']); ?>"></span> <code><?php echo e($c['couleur']); ?></code></td> <!-- cellule -->
                        <td><a href="<?php echo url('produits', ['categorie' => $c['idCategorie']]); ?>" class="cat-pill" style="--cat: <?php echo e($c['couleur']); ?>"><?php echo (int) $c['nbProduits']; ?> produit(s)</a></td> <!-- cellule -->
                        <td><?php echo date('d/m/Y', strtotime($c['dateCreation'])); ?></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <div class="actions"> <!-- bloc « actions » -->
                                <a href="<?php echo BASE_URL; ?>/FrontOffice/views/categorie.php?id=<?php echo $c['idCategorie']; ?>" target="_blank" class="btn btn-ghost btn-icon" aria-label="Voir sur le site" title="Voir sur le site"><?php echo icon('eye', 16); ?></a> <!-- lien -->
                                <a href="<?php echo url('produit-ajouter', ['categorie' => $c['idCategorie']]); ?>" class="btn btn-ghost btn-icon" aria-label="Ajouter un produit dans <?php echo e($c['nom']); ?>" title="Ajouter un produit ici"><?php echo icon('plus', 16); ?></a> <!-- lien -->
                                <a href="<?php echo url('categorie-modifier', ['id' => $c['idCategorie']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier <?php echo e($c['nom']); ?>" title="Modifier"><?php echo icon('edit', 16); ?></a> <!-- lien -->
                                <form method="post" action="<?php echo url('categorie-supprimer'); ?>" data-confirm="Supprimer la catégorie « <?php echo e($c['nom']); ?> » ?"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthController::champCsrf(); ?> <!-- jeton CSRF caché -->
                                    <input type="hidden" name="id" value="<?php echo $c['idCategorie']; ?>"> <!-- champ caché -->
                                    <button type="submit" class="btn btn-danger btn-icon" aria-label="Supprimer <?php echo e($c['nom']); ?>" title="<?php echo $c['nbProduits'] > 0 ? 'Videz d\'abord la catégorie' : 'Supprimer'; ?>"><?php echo icon('trash', 16); ?></button> <!-- bouton d'envoi -->
                                </form> <!-- fin de form -->
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
