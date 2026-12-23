<section class="card denied">
    <div class="denied-ic"><?php echo icon('lock', 40); ?></div> <!-- bloc « denied-ic » -->
    <h1>Accès refusé</h1> <!-- titre principal -->
    <p class="muted">Votre rôle <strong><?php echo e($moi['nomRole']); ?></strong> n'a pas la permission <code><?php echo e($permission); ?></code>.</p> <!-- texte secondaire -->
    <p class="muted">Demandez à un administrateur de l'ajouter à votre rôle si vous en avez besoin.</p> <!-- texte secondaire -->
    <a href="<?php echo url('dashboard'); ?>" class="btn btn-primary"><?php echo icon('dashboard', 18); ?> Retour au tableau de bord</a> <!-- lien -->
</section> <!-- fin de section -->
