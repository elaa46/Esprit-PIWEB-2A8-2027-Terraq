<?php $retour = http_build_query(array_diff_key($_GET, ['page' => ''])); ?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1>Produits</h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Produits</span></nav> <!-- navigation -->
    </div>
    <a href="<?php echo url('produit-ajouter', $filtres['categorie'] ? ['categorie' => $filtres['categorie']] : []); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouveau produit</a> <!-- lien -->
</div>

<section class="card"> <!-- section « card » -->
    <div class="card-head"> <!-- bloc « card-head » -->
        <h2><?php echo count($produits); ?> produit(s)</h2> <!-- titre de section -->
        <form class="filters" method="get" action="index.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <input type="hidden" name="page" value="produits"> <!-- champ caché -->
            <label for="q" class="sr-only">Rechercher</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" placeholder="Nom, région..." value="<?php echo e($filtres['q']); ?>"> <!-- champ de recherche -->
            <label for="categorie" class="sr-only">Catégorie</label> <!-- étiquette du champ -->
            <select name="categorie" id="categorie" data-autosubmit> <!-- liste déroulante -->
                <option value="">Toutes les catégories</option> <!-- choix de la liste -->
                <?php foreach ($categories as $c): ?> <!-- boucle : un passage par élément de $categories -->
                    <option value="<?php echo $c['idCategorie']; ?>" <?php echo $filtres['categorie'] == $c['idCategorie'] ? 'selected' : ''; ?>><?php echo e($c['nom']); ?></option> <!-- choix de la liste -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </select>
            <label for="visibilite" class="sr-only">Visibilité</label> <!-- étiquette du champ -->
            <select name="visibilite" id="visibilite" data-autosubmit> <!-- liste déroulante -->
                <option value="">Tous</option> <!-- choix de la liste -->
                <option value="masques" <?php echo $filtres['visibilite'] === 'masques' ? 'selected' : ''; ?>>Masqués seulement</option> <!-- choix de la liste -->
            </select>
            <label for="tri" class="sr-only">Trier</label> <!-- étiquette du champ -->
            <select name="tri" id="tri" data-autosubmit> <!-- liste déroulante -->
                <option value="recent" <?php echo $filtres['tri'] === 'recent' ? 'selected' : ''; ?>>Plus récents</option> <!-- choix de la liste -->
                <option value="nom" <?php echo $filtres['tri'] === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option> <!-- choix de la liste -->
                <option value="prix-asc" <?php echo $filtres['tri'] === 'prix-asc' ? 'selected' : ''; ?>>Prix croissant</option> <!-- choix de la liste -->
                <option value="stock" <?php echo $filtres['tri'] === 'stock' ? 'selected' : ''; ?>>Stock le plus bas</option> <!-- choix de la liste -->
            </select>
            <button type="submit" class="btn btn-ghost" aria-label="Filtrer les produits"><?php echo icon('search', 16); ?></button> <!-- bouton d'envoi : aria-label = nom lu par les lecteurs d'écran (le bouton n'a qu'une icône) -->
            <?php if ($filtres['q'] || $filtres['categorie'] || $filtres['visibilite']): ?><a href="<?php echo url('produits'); ?>" class="btn btn-ghost">Effacer</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </form> <!-- fin de form -->
    </div>

    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Origine</th><th>Saison</th><th>Site</th><th>Actions</th></tr> <!-- une ligne -->
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php if (!$produits): ?> <!-- affiché seulement si la condition est vraie -->
                    <tr><td colspan="8" class="empty-row">Aucun produit trouvé.</td></tr> <!-- une ligne -->
                <?php endif; ?> <!-- fin de la condition -->
                <?php foreach ($produits as $p): ?> <!-- boucle : un passage par élément de $produits -->
                    <tr class="<?php echo $p['visible'] ? '' : 'off'; ?>"> <!-- une ligne -->
                        <td> <!-- cellule -->
                            <div class="cell-prod"> <!-- bloc « cell-prod » -->
                                <img src="<?php echo IMG_URL . e($p['image']); ?>" alt=""> <!-- image (alt = texte pour l'accessibilité) -->
                                <div><strong><?php echo e($p['nom']); ?></strong><?php if ($p['bio']): ?> <span class="badge badge-ok">BIO</span><?php endif; ?></div>
                            </div>
                        </td>
                        <td><span class="cat-pill" style="--cat: <?php echo e($p['couleur']); ?>"><?php echo e($p['nomCategorie']); ?></span></td> <!-- cellule -->
                        <td><strong><?php echo prix($p['prix']); ?></strong><br><span class="muted">/ <?php echo e($p['unite']); ?></span></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <?php if ($p['stock'] == 0): ?><span class="badge badge-ko">Rupture</span> <!-- affiché seulement si la condition est vraie -->
                            <?php elseif ($p['stock'] <= 10): ?><span class="badge badge-wait"><?php echo (int) $p['stock']; ?></span> <!-- sinon, si... -->
                            <?php else: echo (int) $p['stock']; endif; ?> <!-- sinon -->
                        </td>
                        <td><?php echo e($p['origine']); ?></td> <!-- cellule -->
                        <td><span class="muted"><?php echo nomMois($p['moisDebut'], true); ?> → <?php echo nomMois($p['moisFin'], true); ?></span></td> <!-- cellule -->
                        <td><?php echo $p['visible'] ? '<span class="badge badge-ok">Visible</span>' : '<span class="badge badge-wait">Masqué</span>'; ?></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <div class="actions"> <!-- bloc « actions » -->
                                <form method="post" action="<?php echo url('produit-visibilite'); ?>"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                                    <input type="hidden" name="id" value="<?php echo $p['idProduit']; ?>"> <!-- champ caché -->
                                    <input type="hidden" name="retour" value="<?php echo e($retour); ?>"> <!-- champ caché -->
                                    <button type="submit" class="btn btn-ghost btn-icon" aria-label="<?php echo $p['visible'] ? 'Masquer' : 'Afficher'; ?> <?php echo e($p['nom']); ?>" title="<?php echo $p['visible'] ? 'Masquer du site' : 'Afficher sur le site'; ?>"><?php echo icon($p['visible'] ? 'eye-off' : 'eye', 16); ?></button> <!-- bouton d'envoi -->
                                </form> <!-- fin de form -->
                                <a href="<?php echo url('produit-modifier', ['id' => $p['idProduit']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier <?php echo e($p['nom']); ?>" title="Modifier"><?php echo icon('edit', 16); ?></a> <!-- lien -->
                                <form method="post" action="<?php echo url('produit-supprimer'); ?>" data-confirm="Supprimer définitivement « <?php echo e($p['nom']); ?> » ?"> <!-- formulaire envoyé en POST -->
                                    <?php echo AuthCatalogueController::champCsrf(); ?> <!-- jeton CSRF caché -->
                                    <input type="hidden" name="id" value="<?php echo $p['idProduit']; ?>"> <!-- champ caché -->
                                    <input type="hidden" name="retour" value="<?php echo e($retour); ?>"> <!-- champ caché -->
                                    <button type="submit" class="btn btn-danger btn-icon" aria-label="Supprimer <?php echo e($p['nom']); ?>" title="Supprimer"><?php echo icon('trash', 16); ?></button> <!-- bouton d'envoi -->
                                </form> <!-- fin de form -->
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
