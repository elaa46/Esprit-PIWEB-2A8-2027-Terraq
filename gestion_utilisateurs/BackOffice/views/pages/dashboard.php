<?php
$maxJour = max(1, max(array_column($parJour, 'nb')));
$joursFr = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1>Bonjour <?php echo e($moi['prenom']); ?></h1> <!-- titre principal -->
        <p class="muted">Vue d'ensemble des comptes TERRAQ · vous êtes <?php echo e($moi['nomRole']); ?></p> <!-- texte secondaire -->
    </div>
    <?php if (AuthController::peut('utilisateurs.gerer')): ?> <!-- affiché seulement si la condition est vraie -->
        <a href="<?php echo url('utilisateur-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouvel utilisateur</a> <!-- lien -->
    <?php endif; ?> <!-- fin de la condition -->
</div>

<!-- ========== Chiffres clés ========== -->
<div class="kpis"> <!-- bloc « kpis » -->
    <a href="<?php echo url('utilisateurs'); ?>" class="kpi"><span class="ic"><?php echo icon('users', 24); ?></span><div><strong><?php echo $stats['total']; ?></strong><span>Utilisateurs · <?php echo $stats['nouveaux7j']; ?> nouveaux cette semaine</span></div></a> <!-- lien -->
    <a href="<?php echo url('utilisateurs', ['statut' => 'en_attente']); ?>" class="kpi"><span class="ic"><?php echo icon('clock', 24); ?></span><div><strong><?php echo $stats['en_attente']; ?></strong><span>Comptes à valider</span></div></a> <!-- lien -->
    <div class="kpi"><span class="ic"><?php echo icon('login', 24); ?></span><div><strong><?php echo $stats['connectes24h']; ?></strong><span>Connectés ces dernières 24 h</span></div></div> <!-- bloc « kpi » -->
    <a href="<?php echo url('utilisateurs', ['statut' => 'bloque']); ?>" class="kpi"><span class="ic"><?php echo icon('lock', 24); ?></span><div><strong><?php echo $stats['bloque']; ?></strong><span>Bloqués · <?php echo $statsJournal['echecs24h']; ?> échec(s) de connexion 24 h</span></div></a> <!-- lien -->
</div>

<div class="grid-2"> <!-- bloc « grid-2 » -->
    <!-- Inscriptions des 7 derniers jours : barres en CSS -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Inscriptions · 7 derniers jours</h2></div> <!-- bloc « card-head » -->
        <div class="chart" role="img" aria-label="Nombre d'inscriptions par jour"> <!-- bloc « chart » -->
            <?php foreach ($parJour as $j): ?> <!-- boucle : un passage par élément de $parJour -->
                <div class="col"> <!-- bloc « col » -->
                    <span class="val"><?php echo $j['nb'] ?: ''; ?></span> <!-- élément « val » -->
                    <span class="bar" style="height: <?php echo max(3, round($j['nb'] / $maxJour * 100)); ?>%" title="<?php echo $j['nb']; ?> inscription(s)"></span> <!-- élément « bar » -->
                </div>
            <?php endforeach; ?> <!-- fin de la boucle -->
        </div>
        <div class="chart-labels"> <!-- bloc « chart-labels » -->
            <?php foreach ($parJour as $j): ?><span><?php echo $joursFr[date('w', strtotime($j['jour']))] . ' ' . date('d', strtotime($j['jour'])); ?></span><?php endforeach; ?> <!-- boucle : un passage par élément de $parJour -->
        </div>
    </section> <!-- fin de section -->

    <!-- Répartition par rôle -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Utilisateurs par rôle</h2><?php if (AuthController::peut('roles.gerer')): ?><a href="<?php echo url('roles'); ?>" class="btn btn-ghost btn-sm">Gérer</a><?php endif; ?></div> <!-- bloc « card-head » -->
        <?php foreach ($roles as $r): ?> <!-- boucle : un passage par élément de $roles -->
            <div class="hbar" style="--cat: <?php echo e($r['couleur']); ?>"> <!-- bloc « hbar » -->
                <div class="hbar-top"><span><span class="dot"></span><?php echo e($r['nom']); ?></span><strong><?php echo (int) $r['nbUtilisateurs']; ?></strong></div> <!-- bloc « hbar-top » -->
                <div class="hbar-track"><span style="width: <?php echo round($r['nbUtilisateurs'] / $maxRole * 100); ?>%"></span></div> <!-- bloc « hbar-track » -->
            </div>
        <?php endforeach; ?> <!-- fin de la boucle -->
    </section> <!-- fin de section -->
</div>

<div class="grid-2"> <!-- bloc « grid-2 » -->
    <!-- Comptes agriculteurs à valider -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Comptes en attente de validation</h2><span class="badge badge-wait"><?php echo count($enAttente); ?></span></div> <!-- bloc « card-head » -->
        <?php if (!$enAttente): ?><p class="muted">Aucun compte à valider.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php foreach ($enAttente as $u): ?> <!-- boucle : un passage par élément de $enAttente -->
            <div class="list-item"> <!-- bloc « list-item » -->
                <a href="<?php echo url('utilisateur-voir', ['id' => $u['idUtilisateur']]); ?>" class="cell-user"> <!-- lien -->
                    <?php echo avatar($u); ?> <!-- valeur affichée par PHP -->
                    <div><strong><?php echo e($u['prenom'] . ' ' . $u['nom']); ?></strong><span><?php echo e($u['email']); ?> · inscrit <?php echo ilYa($u['dateInscription']); ?></span></div>
                </a>
                <?php if (AuthController::peut('utilisateurs.gerer')): ?> <!-- affiché seulement si la condition est vraie -->
                    <form method="post" action="<?php echo url('utilisateur-statut'); ?>"> <!-- formulaire envoyé en POST -->
                        <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                        <input type="hidden" name="id" value="<?php echo $u['idUtilisateur']; ?>"> <!-- champ caché -->
                        <input type="hidden" name="statut" value="actif"> <!-- champ caché -->
                        <button type="submit" class="btn btn-primary btn-sm"><?php echo icon('check', 16); ?> Valider</button> <!-- bouton d'envoi -->
                    </form> <!-- fin de form -->
                <?php endif; ?> <!-- fin de la condition -->
            </div>
        <?php endforeach; ?> <!-- fin de la boucle -->
    </section> <!-- fin de section -->

    <!-- Dernières connexions -->
    <section class="card"> <!-- section « card » -->
        <div class="card-head"><h2>Dernières connexions</h2><?php if (AuthController::peut('journal.voir')): ?><a href="<?php echo url('journal'); ?>" class="btn btn-ghost btn-sm">Journal</a><?php endif; ?></div> <!-- bloc « card-head » -->
        <?php if (!AuthController::peut('journal.voir')): ?><p class="muted">Votre rôle ne permet pas de voir le journal.</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        <?php foreach ($journal as $j): ?> <!-- boucle : un passage par élément de $journal -->
            <div class="list-item"> <!-- bloc « list-item » -->
                <div class="cell-user"> <!-- bloc « cell-user » -->
                    <span class="dot-status <?php echo $j['succes'] ? 'ok' : 'ko'; ?>"></span> <!-- élément « dot-status » -->
                    <div><strong><?php echo e($j['prenom'] ? $j['prenom'] . ' ' . $j['nom'] : $j['email']); ?></strong><span><?php echo e($j['motif']); ?> · <?php echo e($j['navigateur']); ?></span></div>
                </div>
                <span class="muted"><?php echo ilYa($j['dateConnexion']); ?></span> <!-- élément « muted » -->
            </div>
        <?php endforeach; ?> <!-- fin de la boucle -->
    </section> <!-- fin de section -->
</div>
