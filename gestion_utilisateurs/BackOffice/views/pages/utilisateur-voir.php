<?php
$peutGerer = AuthController::peut('utilisateurs.gerer') && !($u['codeRole'] === 'ADMIN' && !AuthController::estAdmin());
$estMoi = $u['idUtilisateur'] == $moi['idUtilisateur'];
$completion = UtilisateurController::completionProfil($u);
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1>Fiche utilisateur</h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('utilisateurs'); ?>">Utilisateurs</a> / <span><?php echo e($u['prenom'] . ' ' . $u['nom']); ?></span></nav> <!-- navigation -->
    </div>
    <?php if ($peutGerer): ?> <!-- affiché seulement si la condition est vraie -->
        <div class="actions"> <!-- bloc « actions » -->
            <a href="<?php echo url('utilisateur-modifier', ['id' => $u['idUtilisateur']]); ?>" class="btn btn-primary"><?php echo icon('edit', 18); ?> Modifier</a> <!-- lien -->
            <?php if (!$estMoi): ?> <!-- affiché seulement si la condition est vraie -->
                <form method="post" action="<?php echo url('utilisateur-statut'); ?>" <?php echo $u['statut'] === 'actif' ? 'data-confirm="Bloquer ce compte ?"' : ''; ?>> <!-- formulaire envoyé en POST -->
                    <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                    <input type="hidden" name="id" value="<?php echo $u['idUtilisateur']; ?>"> <!-- champ caché -->
                    <input type="hidden" name="retour" value="voir"> <!-- champ caché -->
                    <input type="hidden" name="statut" value="<?php echo $u['statut'] === 'actif' ? 'bloque' : 'actif'; ?>"> <!-- champ caché -->
                    <?php if ($u['statut'] === 'actif'): ?> <!-- affiché seulement si la condition est vraie -->
                        <button type="submit" class="btn btn-warn"><?php echo icon('lock', 18); ?> Bloquer</button> <!-- bouton d'envoi -->
                    <?php else: ?> <!-- sinon -->
                        <button type="submit" class="btn btn-ok"><?php echo icon('check', 18); ?> <?php echo $u['statut'] === 'en_attente' ? 'Valider le compte' : 'Débloquer'; ?></button> <!-- bouton d'envoi -->
                    <?php endif; ?> <!-- fin de la condition -->
                </form> <!-- fin de form -->
            <?php endif; ?> <!-- fin de la condition -->
        </div>
    <?php endif; ?> <!-- fin de la condition -->
</div>

<section class="card user-hero" style="--role: <?php echo e($u['couleurRole']); ?>"> <!-- section « card » -->
    <?php echo avatar($u, 'avatar-lg'); ?> <!-- valeur affichée par PHP -->
    <div class="who"> <!-- bloc « who » -->
        <h2><?php echo e($u['prenom'] . ' ' . $u['nom']); ?> <?php echo $estMoi ? '<span class="badge badge-info">Vous</span>' : ''; ?></h2> <!-- titre de section -->
        <div class="tags"><?php echo badgeRole($u['nomRole'], $u['couleurRole']); ?> <?php echo badgeStatut($u['statut']); ?></div> <!-- bloc « tags » -->
        <?php if ($u['bio']): ?><p class="muted">« <?php echo e($u['bio']); ?> »</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    </div>
    <div class="mini-ring" style="--p: <?php echo $completion; ?>" title="Profil complété à <?php echo $completion; ?> %"><?php echo $completion; ?>%</div> <!-- bloc « mini-ring » -->
</section> <!-- fin de section -->

<div class="grid-2"> <!-- bloc « grid-2 » -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Informations</h2></div> <!-- bloc « card-head » -->
        <dl class="details">
            <dt>E-mail</dt><dd><?php echo e($u['email']); ?></dd>
            <dt>Téléphone</dt><dd><?php echo $u['telephone'] ? e($u['telephone']) : '<span class="muted">—</span>'; ?></dd>
            <dt>Ville</dt><dd><?php echo $u['ville'] ? e($u['ville']) : '<span class="muted">—</span>'; ?></dd>
            <dt>Inscription</dt><dd><?php echo date('d/m/Y à H:i', strtotime($u['dateInscription'])); ?></dd>
            <dt>Dernière connexion</dt><dd><?php echo ilYa($u['derniereConnexion']); ?></dd>
            <dt>Erreurs de mot de passe</dt><dd><?php echo (int) $u['tentativesEchouees']; ?> / <?php echo MAX_TENTATIVES; ?>
                <?php if ($u['bloqueJusqua'] && strtotime($u['bloqueJusqua']) > time()): ?><span class="badge badge-ko">Verrouillé jusqu'à <?php echo date('H:i', strtotime($u['bloqueJusqua'])); ?></span><?php endif; ?></dd> <!-- affiché seulement si la condition est vraie -->
        </dl>
    </section> <!-- fin de section -->

    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Permissions du rôle</h2><span class="muted"><?php echo count($acces); ?></span></div> <!-- bloc « card-head » -->
        <ul class="perm-list"> <!-- liste -->
            <?php foreach ($acces as $p): ?> <!-- boucle : un passage par élément de $acces -->
                <li><?php echo icon('check', 16); ?> <?php echo e($p['libelle']); ?> <code><?php echo e($p['code']); ?></code></li> <!-- élément de liste -->
            <?php endforeach; ?> <!-- fin de la boucle -->
        </ul>
    </section> <!-- fin de section -->
</div>

<?php if (AuthController::peut('journal.voir')): ?> <!-- affiché seulement si la condition est vraie -->
<section class="card"> <!-- section « card » -->
    <div class="card-head"><h2>Connexions récentes</h2></div> <!-- bloc « card-head » -->
    <?php if (!$connexions): ?><p class="muted">Aucune connexion enregistrée.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
    <?php foreach ($connexions as $c): ?> <!-- boucle : un passage par élément de $connexions -->
        <div class="list-item"> <!-- bloc « list-item » -->
            <div class="cell-user"> <!-- bloc « cell-user » -->
                <span class="dot-status <?php echo $c['succes'] ? 'ok' : 'ko'; ?>"></span> <!-- élément « dot-status » -->
                <div><strong><?php echo e($c['motif']); ?></strong><span><?php echo e($c['navigateur']); ?> · <?php echo e($c['ip']); ?></span></div>
            </div>
            <span class="muted"><?php echo date('d/m/Y H:i', strtotime($c['dateConnexion'])); ?></span> <!-- élément « muted » -->
        </div>
    <?php endforeach; ?> <!-- fin de la boucle -->
</section> <!-- fin de section -->
<?php endif; ?> <!-- fin de la condition -->

<?php if ($peutGerer && !$estMoi): ?> <!-- affiché seulement si la condition est vraie -->
<section class="card danger-zone"> <!-- section « card » -->
    <div>
        <h2>Supprimer ce compte</h2> <!-- titre de section -->
        <p class="muted">Action définitive. Le journal garde les connexions, sans le nom de la personne.</p> <!-- texte secondaire -->
    </div>
    <form method="post" action="<?php echo url('utilisateur-supprimer'); ?>" data-confirm="Supprimer définitivement le compte de <?php echo e($u['prenom'] . ' ' . $u['nom']); ?> ?"> <!-- formulaire envoyé en POST -->
        <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
        <input type="hidden" name="id" value="<?php echo $u['idUtilisateur']; ?>"> <!-- champ caché -->
        <button type="submit" class="btn btn-danger"><?php echo icon('trash', 18); ?> Supprimer</button> <!-- bouton d'envoi -->
    </form> <!-- fin de form -->
</section> <!-- fin de section -->
<?php endif; ?> <!-- fin de la condition -->
