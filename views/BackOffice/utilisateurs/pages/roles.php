<div class="title-wrapper">
    <div>
        <h1>Rôles &amp; permissions</h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Rôles</span></nav> <!-- navigation -->
    </div>
    <a href="<?php echo url('role-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouveau rôle</a> <!-- lien -->
</div>

<!-- Cartes des rôles -->
<div class="role-grid"> <!-- bloc « role-grid » -->
    <?php foreach ($roles as $r): ?> <!-- boucle : un passage par élément de $roles -->
        <article class="role-card" style="--role: <?php echo e($r['couleur']); ?>"> <!-- carte -->
            <div class="role-top"> <!-- bloc « role-top » -->
                <?php echo badgeRole($r['nom'], $r['couleur']); ?> <!-- valeur affichée par PHP -->
                <div class="tags"> <!-- bloc « tags » -->
                    <?php if ($r['systeme']): ?><span class="badge badge-info" title="Rôle de base : ne peut pas être supprimé">Base</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                    <?php if ($r['accesBackOffice']): ?><span class="badge badge-wait">Administration</span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                </div>
            </div>
            <p class="muted"><?php echo e($r['description']); ?></p> <!-- texte secondaire -->
            <div class="role-stats"> <!-- bloc « role-stats » -->
                <a href="<?php echo url('utilisateurs', ['role' => $r['idRole']]); ?>"><strong><?php echo (int) $r['nbUtilisateurs']; ?></strong> utilisateur(s)</a> <!-- lien -->
                <span><strong><?php echo (int) $r['nbPermissions']; ?></strong> permission(s)</span>
            </div>
            <code class="role-code"><?php echo e($r['code']); ?></code>
            <div class="actions"> <!-- bloc « actions » -->
                <a href="<?php echo url('role-modifier', ['id' => $r['idRole']]); ?>" class="btn btn-ghost btn-sm"><?php echo icon('edit', 16); ?> Modifier</a> <!-- lien -->
                <?php if (!$r['systeme']): ?> <!-- affiché seulement si la condition est vraie -->
                    <form method="post" action="<?php echo url('role-supprimer'); ?>" data-confirm="Supprimer le rôle « <?php echo e($r['nom']); ?> » ?"> <!-- formulaire envoyé en POST -->
                        <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                        <input type="hidden" name="id" value="<?php echo $r['idRole']; ?>"> <!-- champ caché -->
                        <button type="submit" class="btn btn-danger btn-sm"><?php echo icon('trash', 16); ?> Supprimer</button> <!-- bouton d'envoi -->
                    </form> <!-- fin de form -->
                <?php endif; ?> <!-- fin de la condition -->
            </div>
        </article> <!-- fin de article -->
    <?php endforeach; ?> <!-- fin de la boucle -->
</div>

<!-- Matrice : qui peut faire quoi -->
<section class="card"> <!-- section « card » -->
    <div class="card-head"><h2>Qui peut faire quoi ?</h2></div> <!-- bloc « card-head » -->
    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table class="matrix"> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr> <!-- une ligne -->
                    <th>Permission</th> <!-- titre de colonne -->
                    <?php foreach ($roles as $r): ?><th class="center"><?php echo badgeRole($r['nom'], $r['couleur']); ?></th><?php endforeach; ?> <!-- boucle : un passage par élément de $roles -->
                </tr>
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php foreach ($permissions as $groupe => $liste): ?> <!-- boucle : un passage par élément de $permissions -->
                    <tr class="group-row"><td colspan="<?php echo count($roles) + 1; ?>"><?php echo e($groupe); ?></td></tr> <!-- une ligne -->
                    <?php foreach ($liste as $p): ?> <!-- boucle : un passage par élément de $liste -->
                        <tr> <!-- une ligne -->
                            <td><?php echo e($p['libelle']); ?><br><code><?php echo e($p['code']); ?></code></td> <!-- cellule -->
                            <?php foreach ($roles as $r): ?> <!-- boucle : un passage par élément de $roles -->
                                <td class="center"> <!-- cellule -->
                                    <?php if (in_array($p['code'], $r['codes'], true)): ?> <!-- affiché seulement si la condition est vraie -->
                                        <span class="yes" style="--role: <?php echo e($r['couleur']); ?>" aria-label="Oui"><?php echo icon('check', 16); ?></span> <!-- élément « yes » -->
                                    <?php else: ?> <!-- sinon -->
                                        <span class="no" aria-label="Non">—</span> <!-- élément « no » -->
                                    <?php endif; ?> <!-- fin de la condition -->
                                </td>
                            <?php endforeach; ?> <!-- fin de la boucle -->
                        </tr>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
