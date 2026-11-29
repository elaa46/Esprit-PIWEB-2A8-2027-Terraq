<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

// Page réservée aux membres connectés
AuthController::exigerConnexion();  // page protégée : il faut être connecté

$acces = (new RoleController())->permissionsDetaillees($moi['idRole']);
$connexions = (new JournalController())->lister(['idUtilisateur' => $moi['idUtilisateur'], 'limite' => 6]);
$completion = UtilisateurController::completionProfil($moi);

// ce qu'il reste à compléter
$aFaire = [
    'avatar' => 'Ajouter une photo', 'telephone' => 'Ajouter un téléphone',
    'ville' => 'Indiquer votre ville', 'bio' => 'Écrire quelques mots sur vous',
];

// icône de chaque permission
$iconesAcces = [
    'dashboard.voir' => 'dashboard', 'utilisateurs.voir' => 'users', 'utilisateurs.gerer' => 'edit',
    'roles.gerer' => 'key', 'journal.voir' => 'clock', 'profil.modifier' => 'user',
    'boutique.acheter' => 'basket', 'boutique.vendre' => 'store', 'conseils.demander' => 'sprout', 'conseils.repondre' => 'users',
];

$pageTitle = "Mon espace";  // titre de l'onglet
$currentPage = 'profil';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu" class="container"> <!-- contenu principal de la page -->

    <!-- Bandeau du profil -->
    <section class="profile-hero fade-in" style="--role: <?php echo e($moi['couleurRole']); ?>"> <!-- section « profile-hero » -->
        <div class="profile-cover"></div> <!-- bloc « profile-cover » -->
        <div class="profile-head"> <!-- bloc « profile-head » -->
            <?php echo avatar($moi, 'avatar-xl'); ?> <!-- valeur affichée par PHP -->
            <div class="who"> <!-- bloc « who » -->
                <h1><?php echo e($moi['prenom'] . ' ' . $moi['nom']); ?></h1> <!-- titre principal -->
                <?php echo badgeRole($moi['nomRole'], $moi['couleurRole']); ?> <!-- valeur affichée par PHP -->
                <div class="meta"> <!-- bloc « meta » -->
                    <span><?php echo icon('mail', 15); ?> <?php echo e($moi['email']); ?></span>
                    <?php if ($moi['ville']): ?><span><?php echo icon('pin', 15); ?> <?php echo e($moi['ville']); ?></span><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                    <span><?php echo icon('calendar', 15); ?> Membre depuis le <?php echo date('d/m/Y', strtotime($moi['dateInscription'])); ?></span>
                </div>
            </div>
            <div class="hero-actions"> <!-- bloc « hero-actions » -->
                <a href="profil-modifier.php" class="btn btn-primary"><?php echo icon('edit', 18); ?> Modifier mon profil</a> <!-- lien en forme de bouton -->
                <a href="mot-de-passe.php" class="btn btn-ghost"><?php echo icon('key', 18); ?> Mot de passe</a> <!-- lien en forme de bouton -->
            </div>
        </div>
    </section> <!-- fin de section -->

    <div class="profile-grid"> <!-- bloc « profile-grid » -->
        <div>
            <section class="panel reveal"> <!-- section « panel » -->
                <div class="panel-head"><h2>Mes informations</h2></div> <!-- bloc « panel-head » -->
                <div class="info-list"> <!-- bloc « info-list » -->
                    <div><span>Prénom</span><strong><?php echo e($moi['prenom']); ?></strong></div>
                    <div><span>Nom</span><strong><?php echo e($moi['nom']); ?></strong></div>
                    <div><span>E-mail</span><strong><?php echo e($moi['email']); ?></strong></div>
                    <div><span>Téléphone</span><strong class="<?php echo $moi['telephone'] ? '' : 'vide'; ?>"><?php echo $moi['telephone'] ? e($moi['telephone']) : 'Non renseigné'; ?></strong></div>
                    <div><span>Ville</span><strong class="<?php echo $moi['ville'] ? '' : 'vide'; ?>"><?php echo $moi['ville'] ? e($moi['ville']) : 'Non renseignée'; ?></strong></div>
                    <div><span>Rôle</span><strong><?php echo e($moi['nomRole']); ?></strong></div>
                </div>
                <?php if ($moi['bio']): ?><p style="margin-top:16px" class="muted">« <?php echo e($moi['bio']); ?> »</p><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
            </section> <!-- fin de section -->

            <section class="panel reveal"> <!-- section « panel » -->
                <div class="panel-head"> <!-- bloc « panel-head » -->
                    <h2>Mes accès</h2> <!-- titre de section -->
                    <span class="muted"><?php echo count($acces); ?> permission(s) du rôle <?php echo e($moi['nomRole']); ?></span> <!-- élément « muted » -->
                </div>
                <div class="acces-list"> <!-- bloc « acces-list » -->
                    <?php foreach ($acces as $p): ?> <!-- boucle : un passage par élément de $acces -->
                        <div class="acces-item"> <!-- bloc « acces-item » -->
                            <span class="ic"><?php echo icon($iconesAcces[$p['code']] ?? 'check', 16); ?></span> <!-- élément « ic » -->
                            <div><?php echo e($p['libelle']); ?><small><?php echo e($p['groupe']); ?></small></div>
                        </div>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </div>
                <?php if (AuthController::peut('dashboard.voir')): ?> <!-- affiché seulement si la condition est vraie -->
                    <a href="<?php echo BO_URL; ?>" class="btn btn-outline" style="margin-top:16px"><?php echo icon('dashboard', 18); ?> Ouvrir l'administration</a> <!-- lien -->
                <?php endif; ?> <!-- fin de la condition -->
            </section> <!-- fin de section -->
        </div>

        <div>
            <section class="panel reveal"> <!-- section « panel » -->
                <div class="panel-head"><h2>Profil complété</h2></div> <!-- bloc « panel-head » -->
                <div class="completion"> <!-- bloc « completion » -->
                    <div class="ring" style="--p: <?php echo $completion; ?>"><?php echo $completion; ?>%</div> <!-- bloc « ring » -->
                    <ul> <!-- liste -->
                        <?php foreach ($aFaire as $champ => $texte): ?> <!-- boucle : un passage par élément de $aFaire -->
                            <li class="<?php echo !empty($moi[$champ]) ? 'ok' : ''; ?>"><?php echo icon(!empty($moi[$champ]) ? 'check' : 'plus', 14); ?> <?php echo $texte; ?></li> <!-- élément de liste -->
                        <?php endforeach; ?> <!-- fin de la boucle -->
                    </ul>
                </div>
            </section> <!-- fin de section -->

            <section class="panel reveal"> <!-- section « panel » -->
                <div class="panel-head"><h2>Dernières connexions</h2></div> <!-- bloc « panel-head » -->
                <?php if (!empty($_SESSION['precedenteConnexion'])): ?> <!-- affiché seulement si la condition est vraie -->
                    <p class="note"><?php echo icon('clock', 16); ?> Avant celle-ci, votre dernière connexion date de <?php echo ilYa($_SESSION['precedenteConnexion']); ?>.</p> <!-- paragraphe -->
                <?php endif; ?> <!-- fin de la condition -->
                <ul class="timeline-list"> <!-- liste -->
                    <?php foreach ($connexions as $c): ?> <!-- boucle : un passage par élément de $connexions -->
                        <li class="<?php echo $c['succes'] ? '' : 'ko'; ?>"> <!-- élément de liste -->
                            <strong><?php echo e($c['motif']); ?></strong> <!-- texte en gras -->
                            <small><?php echo ilYa($c['dateConnexion']); ?> · <?php echo e($c['navigateur']); ?> · <?php echo e($c['ip']); ?></small>
                        </li>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </ul>
                <p class="helper">Une connexion que vous ne reconnaissez pas ? Changez votre mot de passe.</p> <!-- paragraphe -->
            </section> <!-- fin de section -->
        </div>
    </div>

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
