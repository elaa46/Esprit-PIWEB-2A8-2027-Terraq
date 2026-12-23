<?php
require_once __DIR__ . '/includes/init.php';  // on inclut le bloc commun « init »

// Chiffres et rôles affichés sur l'accueil
$stats = (new UtilisateurController())->statistiques();
$roleC = new RoleController();  // nouvel objet RoleController
$roles = [];  // tableau vide au départ
foreach ($roleC->lister() as $r) {  // on parcourt chaque élément de $roleC->lister()
    if (!$r['accesBackOffice']) {                 // on présente seulement les rôles du site public
        $r['acces'] = $roleC->permissionsDetaillees($r['idRole']);
        $roles[] = $r;
    }
}
$icones = ['AGRICULTEUR' => 'sprout', 'CLIENT' => 'basket', 'CONSEILLER' => 'users'];

$pageTitle = "Accueil";  // titre de l'onglet
$currentPage = 'index';  // page courante (lien actif du menu)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once 'includes/head.php'; ?> <!-- bloc commun « head » -->
</head>

<body>

<?php require_once 'includes/spinner.php'; ?> <!-- bloc commun « spinner » -->
<?php require_once 'includes/navbar.php'; ?> <!-- bloc commun « navbar » -->

<main id="contenu"> <!-- contenu principal de la page -->

    <!-- HERO -->
    <section class="hero"> <!-- section « hero » -->
        <span class="blob blob-1"></span> <!-- élément « blob » -->
        <span class="blob blob-2"></span> <!-- élément « blob » -->
        <div class="container hero-grid"> <!-- bloc « container » -->
            <div class="hero-text"> <!-- bloc « hero-text » -->
                <span class="eyebrow fade-in"><?php echo icon('users', 16); ?> La communauté TERRAQ</span> <!-- élément « eyebrow » -->
                <h1 class="fade-in" style="--i:1">Un compte, et toute la ferme <span>vous ouvre ses portes</span></h1> <!-- titre principal -->
                <p class="fade-in" style="--i:2"> <!-- paragraphe -->
                    Agriculteurs, clients et conseillers : chacun a son espace sur TERRAQ,
                    avec les accès qui correspondent à son rôle. Vos données restent protégées.
                </p>
                <div class="hero-actions fade-in" style="--i:3"> <!-- bloc « hero-actions » -->
                    <?php if ($moi): ?> <!-- affiché seulement si la condition est vraie -->
                        <a href="profil.php" class="btn btn-primary"><?php echo icon('user', 18); ?> Aller à mon espace</a> <!-- lien en forme de bouton -->
                    <?php else: ?> <!-- sinon -->
                        <a href="inscription.php" class="btn btn-primary"><?php echo icon('sprout', 18); ?> Créer mon compte</a> <!-- lien en forme de bouton -->
                        <a href="connexion.php" class="btn btn-outline"><?php echo icon('login', 18); ?> J'ai déjà un compte</a> <!-- lien en forme de bouton -->
                    <?php endif; ?> <!-- fin de la condition -->
                </div>
                <div class="hero-stats fade-in" style="--i:4"> <!-- bloc « hero-stats » -->
                    <div><strong data-count="<?php echo $stats['actif']; ?>">0</strong><span>membres actifs</span></div>
                    <div><strong data-count="<?php echo count($roles); ?>">0</strong><span>types de comptes</span></div>
                    <div><strong data-count="<?php echo $stats['nouveaux7j']; ?>">0</strong><span>inscrits cette semaine</span></div>
                </div>
            </div>

            <div class="hero-visual fade-in" style="--i:2"> <!-- bloc « hero-visual » -->
                <div class="hero-img"> <!-- bloc « hero-img » -->
                    <img src="<?php echo IMG_URL; ?>etal.jpg" alt="Agriculteurs sur un marché de légumes frais" width="800" height="800"> <!-- image (alt = texte pour l'accessibilité) -->
                </div>
                <div class="float-card one"> <!-- bloc « float-card » -->
                    <span class="ic"><?php echo icon('shield'); ?></span> <!-- élément « ic » -->
                    <div><strong>Compte protégé</strong>Mot de passe chiffré</div>
                </div>
                <div class="float-card two"> <!-- bloc « float-card » -->
                    <span class="ic"><?php echo icon('key'); ?></span> <!-- élément « ic » -->
                    <div><strong>Accès par rôle</strong>Chacun voit ce qu'il doit</div>
                </div>
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- BANDE DÉFILANTE -->
    <div class="marquee" aria-hidden="true"> <!-- bloc « marquee » -->
        <div class="marquee-track"> <!-- bloc « marquee-track » -->
            <?php for ($k = 0; $k < 2; $k++): foreach (['Agriculteurs', 'Clients', 'Conseillers agricoles', 'Comptes vérifiés', 'Données protégées', 'Rôles et permissions'] as $t): ?> <!-- boucle -->
                <span><?php echo icon('leaf', 16); ?> <?php echo $t; ?></span>
            <?php endforeach; endfor; ?> <!-- fin de la boucle -->
        </div>
    </div>

    <!-- RÔLES -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow"><?php echo icon('key', 16); ?> Rôles</span> <!-- élément « eyebrow » -->
                    <h2>Quel membre êtes-vous ?</h2> <!-- titre de section -->
                    <p>Chaque rôle a ses propres accès sur la plateforme.</p> <!-- paragraphe -->
                </div>
            </div>
            <div class="role-cards"> <!-- bloc « role-cards » -->
                <?php foreach ($roles as $i => $r): ?> <!-- boucle : un passage par élément de $roles -->
                    <article class="role-card reveal" style="--i: <?php echo $i; ?>; --role: <?php echo e($r['couleur']); ?>"> <!-- carte -->
                        <span class="ic"><?php echo icon($icones[$r['code']] ?? 'user', 26); ?></span> <!-- élément « ic » -->
                        <h3><?php echo e($r['nom']); ?></h3> <!-- sous-titre -->
                        <span class="count"><?php echo (int) $r['nbUtilisateurs']; ?> membre<?php echo $r['nbUtilisateurs'] > 1 ? 's' : ''; ?></span> <!-- élément « count » -->
                        <ul> <!-- liste -->
                            <?php foreach ($r['acces'] as $p): ?> <!-- boucle : un passage par élément de $r['acces'] -->
                                <li><?php echo icon('check', 16); ?> <?php echo e($p['libelle']); ?></li> <!-- élément de liste -->
                            <?php endforeach; ?> <!-- fin de la boucle -->
                        </ul>
                    </article> <!-- fin de article -->
                <?php endforeach; ?> <!-- fin de la boucle -->
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- ÉTAPES -->
    <section class="section" style="background: var(--sable)"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow">En 3 étapes</span> <!-- élément « eyebrow » -->
                    <h2>Comment rejoindre TERRAQ ?</h2> <!-- titre de section -->
                </div>
            </div>
            <div class="steps"> <!-- bloc « steps » -->
                <div class="step reveal" style="--i:0"> <!-- bloc « step » -->
                    <span class="ic"><?php echo icon('user', 26); ?></span> <!-- élément « ic » -->
                    <h3>Créez votre compte</h3> <!-- sous-titre -->
                    <p>Choisissez « Agriculteur » ou « Client », puis un mot de passe solide.</p> <!-- paragraphe -->
                </div>
                <div class="step reveal" style="--i:1"> <!-- bloc « step » -->
                    <span class="ic"><?php echo icon('shield', 26); ?></span> <!-- élément « ic » -->
                    <h3>Faites-vous valider</h3> <!-- sous-titre -->
                    <p>Les comptes agriculteurs sont vérifiés par un modérateur. Les clients entrent tout de suite.</p> <!-- paragraphe -->
                </div>
                <div class="step reveal" style="--i:2"> <!-- bloc « step » -->
                    <span class="ic"><?php echo icon('sprout', 26); ?></span> <!-- élément « ic » -->
                    <h3>Complétez votre profil</h3> <!-- sous-titre -->
                    <p>Ajoutez une photo, votre ville et quelques mots : votre profil inspire confiance.</p> <!-- paragraphe -->
                </div>
            </div>
        </div>
    </section> <!-- fin de section -->

    <!-- SÉCURITÉ -->
    <section class="section"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="section-head reveal"> <!-- bloc « section-head » -->
                <div>
                    <span class="eyebrow"><?php echo icon('lock', 16); ?> Sécurité</span> <!-- élément « eyebrow » -->
                    <h2>Vos données sont protégées</h2> <!-- titre de section -->
                </div>
            </div>
            <div class="security-grid"> <!-- bloc « security-grid » -->
                <div class="security-item reveal" style="--i:0"><span class="ic"><?php echo icon('lock', 22); ?></span><h3>Mot de passe chiffré</h3><p>Personne ne peut le lire, même pas l'administrateur.</p></div> <!-- bloc « security-item » -->
                <div class="security-item reveal" style="--i:1"><span class="ic"><?php echo icon('shield', 22); ?></span><h3>Anti force brute</h3><p>Après <?php echo MAX_TENTATIVES; ?> erreurs, le compte est verrouillé <?php echo DUREE_BLOCAGE_MINUTES; ?> minutes.</p></div> <!-- bloc « security-item » -->
                <div class="security-item reveal" style="--i:2"><span class="ic"><?php echo icon('clock', 22); ?></span><h3>Session limitée</h3><p>Déconnexion automatique après 30 minutes d'inactivité.</p></div> <!-- bloc « security-item » -->
                <div class="security-item reveal" style="--i:3"><span class="ic"><?php echo icon('key', 22); ?></span><h3>Lien temporaire</h3><p>Le lien « mot de passe oublié » ne marche que <?php echo DUREE_LIEN_RESET_MINUTES; ?> minutes.</p></div> <!-- bloc « security-item » -->
            </div>
        </div>
    </section> <!-- fin de section -->

    <?php if (!$moi): ?> <!-- affiché seulement si la condition est vraie -->
    <section class="section" style="padding-top:0"> <!-- section « section » -->
        <div class="container"> <!-- bloc « container » -->
            <div class="promo reveal"> <!-- bloc « promo » -->
                <div>
                    <span class="eyebrow" style="color: var(--or-clair)"><?php echo icon('sprout', 16); ?> Agriculteurs</span> <!-- élément « eyebrow » -->
                    <h2>Vendez votre récolte sans intermédiaire</h2> <!-- titre de section -->
                    <p>Créez votre compte agriculteur : après validation, vous pourrez vendre sur TERRAQ et demander des conseils.</p> <!-- paragraphe -->
                    <a href="inscription.php?type=AGRICULTEUR" class="btn btn-or">Je suis agriculteur <?php echo icon('arrow', 18); ?></a> <!-- lien en forme de bouton -->
                </div>
                <img src="<?php echo IMG_URL; ?>champ.jpg" alt="Champ cultivé" loading="lazy"> <!-- image (alt = texte pour l'accessibilité) -->
            </div>
        </div>
    </section> <!-- fin de section -->
    <?php endif; ?> <!-- fin de la condition -->

</main> <!-- fin de main -->

<?php require_once 'includes/footer.php'; ?> <!-- bloc commun « footer » -->
<?php require_once 'includes/scripts.php'; ?> <!-- bloc commun « scripts » -->

</body>

</html>
