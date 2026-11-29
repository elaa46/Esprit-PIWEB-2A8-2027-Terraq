<?php
$action = $modeEdition ? url('role-modifier', ['id' => $role['idRole']]) : url('role-ajouter');
$estAdminRole = $modeEdition && $role['code'] === 'ADMIN';
$codeBloque = $modeEdition && $role['systeme'];
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1><?php echo $modeEdition ? 'Modifier le rôle' : 'Nouveau rôle'; ?></h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('roles'); ?>">Rôles</a> / <span><?php echo $modeEdition ? e($role['nom']) : 'Ajouter'; ?></span></nav> <!-- navigation -->
    </div>
</div>

<form method="post" action="<?php echo e($action); ?>" class="form-layout" novalidate data-validate> <!-- formulaire envoyé en POST -->
    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->

    <section class="card"> <!-- section « card » -->
        <?php if ($erreurs): ?><div class="alert alert-error" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo classeErreur('nom', $erreurs); ?>"> <!-- bloc « form-group » -->
                <label for="nom">Nom du rôle</label> <!-- étiquette du champ -->
                <input type="text" id="nom" name="nom" value="<?php echo e($d['nom']); ?>" placeholder="Ex : Conseiller agricole" data-rules="required|min:3|max:50"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('nom', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo classeErreur('code', $erreurs); ?>"> <!-- bloc « form-group » -->
                <label for="code">Code</label> <!-- étiquette du champ -->
                <input type="text" id="code" name="code" value="<?php echo e($d['code']); ?>" placeholder="CONSEILLER" data-rules="required|code" <?php echo $codeBloque ? 'readonly' : ''; ?>> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('code', $erreurs) ?: '<p class="helper">' . ($codeBloque ? 'Code d\'un rôle de base : il ne change pas.' : 'MAJUSCULES, utilisé par le programme.') . '</p>'; ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-group <?php echo classeErreur('description', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label for="description">Description</label> <!-- étiquette du champ -->
            <textarea id="description" name="description" data-rules="required|min:10|max:255"><?php echo e($d['description']); ?></textarea> <!-- zone de texte -->
            <?php echo erreurChamp('description', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group <?php echo classeErreur('permissions', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label>Permissions <span class="muted">(<span id="nbPermissions"><?php echo count($d['permissions']); ?></span> cochée(s))</span></label> <!-- étiquette du champ -->
            <?php if ($estAdminRole): ?><p class="helper">L'administrateur garde toujours toutes les permissions.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            <?php foreach ($permissions as $groupe => $liste): ?> <!-- boucle : un passage par élément de $permissions -->
                <div class="perm-group"> <!-- bloc « perm-group » -->
                    <div class="perm-group-head"> <!-- bloc « perm-group-head » -->
                        <strong><?php echo e($groupe); ?></strong> <!-- texte en gras -->
                        <?php if (!$estAdminRole): ?><button type="button" class="btn btn-ghost btn-sm" data-check-groupe="<?php echo e($groupe); ?>">Tout cocher / décocher</button><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                    </div>
                    <div class="perm-grid"> <!-- bloc « perm-grid » -->
                        <?php foreach ($liste as $p): ?> <!-- boucle : un passage par élément de $liste -->
                            <label class="perm-check"> <!-- étiquette du champ -->
                                <input type="checkbox" name="permissions[]" value="<?php echo $p['idPermission']; ?>" data-groupe="<?php echo e($groupe); ?>"
                                    <?php echo in_array((int) $p['idPermission'], $d['permissions'], true) || $estAdminRole ? 'checked' : ''; ?> <?php echo $estAdminRole ? 'disabled' : ''; ?>> <!-- valeur affichée par PHP -->
                                <span><?php echo e($p['libelle']); ?><code><?php echo e($p['code']); ?></code></span>
                            </label>
                        <?php endforeach; ?> <!-- fin de la boucle -->
                    </div>
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
            <?php echo erreurChamp('permissions', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>
    </section> <!-- fin de section -->

    <aside class="card sticky"> <!-- colonne latérale -->
        <h2>Apparence et accès</h2> <!-- titre de section -->

        <div class="form-group <?php echo classeErreur('couleur', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label for="couleur">Couleur du rôle</label> <!-- étiquette du champ -->
            <div class="color-row"> <!-- bloc « color-row » -->
                <input type="color" id="couleur" name="couleur" value="<?php echo e($d['couleur']); ?>" data-rules="hex"> <!-- champ de saisie (color) -->
                <code id="couleurCode"><?php echo e(strtoupper($d['couleur'])); ?></code>
            </div>
            <p class="helper">Aperçu de l'étiquette :</p> <!-- paragraphe -->
            <span class="role-pill" id="apercuRole" style="--role: <?php echo e($d['couleur']); ?>"><?php echo e($d['nom'] ?: 'Nom du rôle'); ?></span> <!-- élément « role-pill » -->
            <?php echo erreurChamp('couleur', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group"> <!-- bloc « form-group » -->
            <label class="checkbox"><input type="checkbox" name="accesBackOffice" value="1" <?php echo $d['accesBackOffice'] ? 'checked' : ''; ?> <?php echo $estAdminRole ? 'disabled' : ''; ?>> Accès à l'administration</label> <!-- étiquette du champ -->
            <p class="helper">Ce rôle pourra se connecter au BackOffice (il lui faut aussi « Voir le tableau de bord »).</p> <!-- paragraphe -->
        </div>

        <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Créer le rôle'; ?></button> <!-- bouton d'envoi -->
        <a href="<?php echo url('roles'); ?>" class="btn btn-ghost btn-block">Annuler</a> <!-- lien -->
    </aside> <!-- fin de aside -->
</form> <!-- fin de form -->
