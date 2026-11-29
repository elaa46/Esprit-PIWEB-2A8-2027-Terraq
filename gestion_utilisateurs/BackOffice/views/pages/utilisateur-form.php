<?php
$action = $modeEdition ? url('utilisateur-modifier', ['id' => $cible['idUtilisateur']]) : url('utilisateur-ajouter');
$estMoi = $modeEdition && $cible['idUtilisateur'] == $moi['idUtilisateur'];
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1><?php echo $modeEdition ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur'; ?></h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('utilisateurs'); ?>">Utilisateurs</a> / <span><?php echo $modeEdition ? e($cible['prenom'] . ' ' . $cible['nom']) : 'Ajouter'; ?></span></nav> <!-- navigation -->
    </div>
</div>

<form method="post" action="<?php echo e($action); ?>" class="form-layout" novalidate data-validate> <!-- formulaire envoyé en POST -->
    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->

    <section class="card"> <!-- section « card » -->
        <?php if ($erreurs): ?><div class="alert alert-error" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo classeErreur('prenom', $erreurs); ?>"> <!-- bloc « form-group » -->
                <label for="prenom">Prénom</label> <!-- étiquette du champ -->
                <input type="text" id="prenom" name="prenom" value="<?php echo e($d['prenom']); ?>" data-rules="required|nom"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('prenom', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo classeErreur('nom', $erreurs); ?>"> <!-- bloc « form-group » -->
                <label for="nom">Nom</label> <!-- étiquette du champ -->
                <input type="text" id="nom" name="nom" value="<?php echo e($d['nom']); ?>" data-rules="required|nom"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('nom', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-group <?php echo classeErreur('email', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label for="email">E-mail</label> <!-- étiquette du champ -->
            <input type="email" id="email" name="email" value="<?php echo e($d['email']); ?>" data-rules="required|email|max:120"> <!-- champ de saisie (email) -->
            <?php echo erreurChamp('email', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo classeErreur('telephone', $erreurs); ?>"> <!-- bloc « form-group » -->
                <label for="telephone">Téléphone <span class="muted">(optionnel)</span></label> <!-- étiquette du champ -->
                <input type="text" id="telephone" name="telephone" inputmode="numeric" value="<?php echo e($d['telephone'] ?? ''); ?>" placeholder="22 123 456" data-rules="telephone"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('telephone', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo classeErreur('ville', $erreurs); ?>"> <!-- bloc « form-group » -->
                <label for="ville">Ville <span class="muted">(optionnel)</span></label> <!-- étiquette du champ -->
                <select id="ville" name="ville"> <!-- liste déroulante -->
                    <option value="">-- Choisir --</option> <!-- choix de la liste -->
                    <?php foreach (UtilisateurController::villes() as $v): ?>
                        <option <?php echo ($d['ville'] ?? '') === $v ? 'selected' : ''; ?>><?php echo $v; ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php echo erreurChamp('ville', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-group <?php echo classeErreur('bio', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label for="bio">Bio <span class="muted">(optionnel)</span></label> <!-- étiquette du champ -->
            <textarea id="bio" name="bio" data-rules="max:255"><?php echo e($d['bio'] ?? ''); ?></textarea> <!-- zone de texte -->
            <?php echo erreurChamp('bio', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group <?php echo classeErreur('motDePasse', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label for="motDePasse"><?php echo $modeEdition ? 'Nouveau mot de passe <span class="muted">(laisser vide pour ne pas changer)</span>' : 'Mot de passe'; ?></label> <!-- étiquette du champ -->
            <input type="password" id="motDePasse" name="motDePasse" autocomplete="new-password" data-rules="<?php echo $modeEdition ? 'motdepasse' : 'required|motdepasse'; ?>"> <!-- champ de saisie (password) -->
            <?php echo erreurChamp('motDePasse', $erreurs) ?: '<p class="helper">8 caractères, une majuscule, une minuscule et un chiffre. Communiquez-le à la personne.</p>'; ?> <!-- valeur affichée par PHP -->
        </div>
    </section> <!-- fin de section -->

    <aside class="card sticky"> <!-- colonne latérale -->
        <h2>Rôle et statut</h2> <!-- titre de section -->

        <div class="form-group <?php echo classeErreur('idRole', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label for="idRole">Rôle</label> <!-- étiquette du champ -->
            <select id="idRole" name="idRole" data-rules="required" <?php echo $estMoi ? 'disabled' : ''; ?>> <!-- liste déroulante -->
                <option value="">-- Choisir --</option> <!-- choix de la liste -->
                <?php foreach ($roles as $r): ?> <!-- boucle : un passage par élément de $roles -->
                    <option value="<?php echo $r['idRole']; ?>" <?php echo $d['idRole'] == $r['idRole'] ? 'selected' : ''; ?>><?php echo e($r['nom']); ?><?php echo $r['accesBackOffice'] ? ' (administration)' : ''; ?></option> <!-- choix de la liste -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </select>
            <?php if ($estMoi): ?><input type="hidden" name="idRole" value="<?php echo $d['idRole']; ?>"><p class="helper">Vous ne pouvez pas changer votre propre rôle.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            <?php if (!AuthController::estAdmin()): ?><p class="helper">En tant que modérateur, vous ne pouvez donner que des rôles du site public.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            <?php echo erreurChamp('idRole', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-group <?php echo classeErreur('statut', $erreurs); ?>"> <!-- bloc « form-group » -->
            <label>Statut du compte</label> <!-- étiquette du champ -->
            <div class="radio-list"> <!-- bloc « radio-list » -->
                <?php foreach (UtilisateurController::statuts() as $code => $libelle): ?>
                    <label class="radio"><input type="radio" name="statut" value="<?php echo $code; ?>" <?php echo $d['statut'] === $code ? 'checked' : ''; ?> <?php echo $estMoi && $code !== 'actif' ? 'disabled' : ''; ?>> <?php echo badgeStatut($code); ?></label> <!-- étiquette du champ -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </div>
            <?php echo erreurChamp('statut', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <button type="submit" class="btn btn-primary btn-block"><?php echo icon('check', 18); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Créer le compte'; ?></button> <!-- bouton d'envoi -->
        <a href="<?php echo $modeEdition ? url('utilisateur-voir', ['id' => $cible['idUtilisateur']]) : url('utilisateurs'); ?>" class="btn btn-ghost btn-block">Annuler</a> <!-- lien -->
    </aside> <!-- fin de aside -->
</form> <!-- fin de form -->
