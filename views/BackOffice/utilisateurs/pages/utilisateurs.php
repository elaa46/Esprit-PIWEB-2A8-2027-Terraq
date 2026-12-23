<?php $peutGerer = AuthController::peut('utilisateurs.gerer'); ?>
<!-- ========== title-wrapper start ========== -->
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h1>Utilisateurs</h1> <!-- titre principal -->
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><a href="<?php echo url('dashboard'); ?>">Tableau de bord</a> / <span>Utilisateurs</span></nav> <!-- navigation -->
    </div>
    <?php if ($peutGerer): ?> <!-- affiché seulement si la condition est vraie -->
        <a href="<?php echo url('utilisateur-ajouter'); ?>" class="btn btn-primary"><?php echo icon('plus', 18); ?> Nouvel utilisateur</a> <!-- lien -->
    <?php endif; ?> <!-- fin de la condition -->
</div>

<!-- Onglets par statut -->
<nav class="status-tabs" aria-label="Filtrer par statut"> <!-- navigation -->
    <a href="<?php echo url('utilisateurs', array_filter(['q' => $filtres['q'], 'role' => $filtres['role']])); ?>" class="<?php echo $filtres['statut'] === '' ? 'active' : ''; ?>">Tous <span><?php echo $stats['total']; ?></span></a> <!-- lien -->
    <?php foreach (UtilisateurController::statuts() as $code => $libelle): ?>
        <a href="<?php echo url('utilisateurs', array_filter(['q' => $filtres['q'], 'role' => $filtres['role'], 'statut' => $code])); ?>" class="<?php echo $filtres['statut'] === $code ? 'active' : ''; ?>"><?php echo $libelle; ?> <span><?php echo $stats[$code]; ?></span></a> <!-- lien -->
    <?php endforeach; ?> <!-- fin de la boucle -->
</nav> <!-- fin de nav -->

<section class="card"> <!-- section « card » -->
    <div class="card-head"> <!-- bloc « card-head » -->
        <h2><?php echo count($utilisateurs); ?> utilisateur(s)</h2> <!-- titre de section -->
        <form class="filters" method="get" action="index.php"> <!-- formulaire GET : les filtres apparaissent dans l'adresse -->
            <input type="hidden" name="page" value="utilisateurs"> <!-- champ caché -->
            <?php if ($filtres['statut']): ?><input type="hidden" name="statut" value="<?php echo e($filtres['statut']); ?>"><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            <label for="q" class="sr-only">Rechercher</label> <!-- étiquette du champ -->
            <input type="search" id="q" name="q" placeholder="Nom, e-mail, ville..." value="<?php echo e($filtres['q']); ?>"> <!-- champ de recherche -->
            <label for="role" class="sr-only">Rôle</label> <!-- étiquette du champ -->
            <select name="role" id="role" data-autosubmit> <!-- liste déroulante -->
                <option value="">Tous les rôles</option> <!-- choix de la liste -->
                <?php foreach ($roles as $r): ?> <!-- boucle : un passage par élément de $roles -->
                    <option value="<?php echo $r['idRole']; ?>" <?php echo $filtres['role'] == $r['idRole'] ? 'selected' : ''; ?>><?php echo e($r['nom']); ?></option> <!-- choix de la liste -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </select>
            <label for="tri" class="sr-only">Trier</label> <!-- étiquette du champ -->
            <select name="tri" id="tri" data-autosubmit> <!-- liste déroulante -->
                <option value="recent" <?php echo $filtres['tri'] === 'recent' ? 'selected' : ''; ?>>Inscription récente</option> <!-- choix de la liste -->
                <option value="nom" <?php echo $filtres['tri'] === 'nom' ? 'selected' : ''; ?>>Nom A → Z</option> <!-- choix de la liste -->
                <option value="connexion" <?php echo $filtres['tri'] === 'connexion' ? 'selected' : ''; ?>>Dernière connexion</option> <!-- choix de la liste -->
            </select>
            <button type="submit" class="btn btn-ghost" aria-label="Rechercher"><?php echo icon('search', 16); ?></button> <!-- bouton d'envoi -->
            <?php if ($filtres['q'] || $filtres['role']): ?><a href="<?php echo url('utilisateurs'); ?>" class="btn btn-ghost">Effacer</a><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
        </form> <!-- fin de form -->
    </div>

    <div class="table-wrap"> <!-- bloc « table-wrap » -->
        <table> <!-- tableau -->
            <thead> <!-- en-tête du tableau -->
                <tr><th>Utilisateur</th><th>Rôle</th><th>Ville</th><th>Statut</th><th>Inscrit</th><th>Dernière connexion</th><th>Actions</th></tr> <!-- une ligne -->
            </thead>
            <tbody> <!-- lignes du tableau -->
                <?php if (!$utilisateurs): ?><tr><td colspan="7" class="empty-row">Aucun utilisateur trouvé.</td></tr><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                <?php foreach ($utilisateurs as $u):
                    $estMoi = $u['idUtilisateur'] == $moi['idUtilisateur'];
                    $protege = $u['codeRole'] === 'ADMIN' && !AuthController::estAdmin();   // modérateur face à un admin
                ?>
                    <tr class="<?php echo $u['statut'] === 'bloque' ? 'off' : ''; ?>"> <!-- une ligne -->
                        <td> <!-- cellule -->
                            <a href="<?php echo url('utilisateur-voir', ['id' => $u['idUtilisateur']]); ?>" class="cell-user"> <!-- lien -->
                                <?php echo avatar($u); ?> <!-- valeur affichée par PHP -->
                                <div><strong><?php echo e($u['prenom'] . ' ' . $u['nom']); ?><?php echo $estMoi ? ' <span class="badge badge-info">Vous</span>' : ''; ?></strong><span><?php echo e($u['email']); ?></span></div>
                            </a>
                        </td>
                        <td><?php echo badgeRole($u['nomRole'], $u['couleurRole']); ?></td> <!-- cellule -->
                        <td><?php echo $u['ville'] ? e($u['ville']) : '<span class="muted">—</span>'; ?></td> <!-- cellule -->
                        <td><?php echo badgeStatut($u['statut']); ?></td> <!-- cellule -->
                        <td><?php echo date('d/m/Y', strtotime($u['dateInscription'])); ?></td> <!-- cellule -->
                        <td><span class="muted"><?php echo ilYa($u['derniereConnexion']); ?></span></td> <!-- cellule -->
                        <td> <!-- cellule -->
                            <div class="actions"> <!-- bloc « actions » -->
                                <a href="<?php echo url('utilisateur-voir', ['id' => $u['idUtilisateur']]); ?>" class="btn btn-ghost btn-icon" aria-label="Voir <?php echo e($u['prenom']); ?>" title="Voir la fiche"><?php echo icon('eye', 16); ?></a> <!-- lien -->
                                <?php if ($peutGerer && !$protege): ?> <!-- affiché seulement si la condition est vraie -->
                                    <a href="<?php echo url('utilisateur-modifier', ['id' => $u['idUtilisateur']]); ?>" class="btn btn-ghost btn-icon" aria-label="Modifier <?php echo e($u['prenom']); ?>" title="Modifier"><?php echo icon('edit', 16); ?></a> <!-- lien -->
                                    <?php if (!$estMoi): ?> <!-- affiché seulement si la condition est vraie -->
                                        <?php if ($u['statut'] === 'actif'): ?> <!-- affiché seulement si la condition est vraie -->
                                            <form method="post" action="<?php echo url('utilisateur-statut'); ?>" data-confirm="Bloquer le compte de <?php echo e($u['prenom'] . ' ' . $u['nom']); ?> ?"> <!-- formulaire envoyé en POST -->
                                                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                                <input type="hidden" name="id" value="<?php echo $u['idUtilisateur']; ?>"> <!-- champ caché -->
                                                <input type="hidden" name="statut" value="bloque"> <!-- champ caché -->
                                                <button type="submit" class="btn btn-warn btn-icon" aria-label="Bloquer <?php echo e($u['prenom']); ?>" title="Bloquer"><?php echo icon('lock', 16); ?></button> <!-- bouton d'envoi -->
                                            </form> <!-- fin de form -->
                                        <?php else: ?> <!-- sinon -->
                                            <form method="post" action="<?php echo url('utilisateur-statut'); ?>"> <!-- formulaire envoyé en POST -->
                                                <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                                <input type="hidden" name="id" value="<?php echo $u['idUtilisateur']; ?>"> <!-- champ caché -->
                                                <input type="hidden" name="statut" value="actif"> <!-- champ caché -->
                                                <button type="submit" class="btn btn-ok btn-icon" aria-label="<?php echo $u['statut'] === 'en_attente' ? 'Valider' : 'Débloquer'; ?> <?php echo e($u['prenom']); ?>" title="<?php echo $u['statut'] === 'en_attente' ? 'Valider le compte' : 'Débloquer'; ?>"><?php echo icon('check', 16); ?></button> <!-- bouton d'envoi -->
                                            </form> <!-- fin de form -->
                                        <?php endif; ?> <!-- fin de la condition -->
                                        <form method="post" action="<?php echo url('utilisateur-supprimer'); ?>" data-confirm="Supprimer définitivement le compte de <?php echo e($u['prenom'] . ' ' . $u['nom']); ?> ?"> <!-- formulaire envoyé en POST -->
                                            <?php echo Securite::champCsrf(); ?> <!-- valeur affichée par PHP -->
                                            <input type="hidden" name="id" value="<?php echo $u['idUtilisateur']; ?>"> <!-- champ caché -->
                                            <button type="submit" class="btn btn-danger btn-icon" aria-label="Supprimer <?php echo e($u['prenom']); ?>" title="Supprimer"><?php echo icon('trash', 16); ?></button> <!-- bouton d'envoi -->
                                        </form> <!-- fin de form -->
                                    <?php endif; ?> <!-- fin de la condition -->
                                <?php endif; ?> <!-- fin de la condition -->
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?> <!-- fin de la boucle -->
            </tbody>
        </table> <!-- fin de table -->
    </div>
</section> <!-- fin de section -->
