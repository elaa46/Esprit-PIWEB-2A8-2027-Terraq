<?php /* BackOffice/views/pages/admin.php : l'administrateur choisit l'agriculteur dont il gère le registre */ ?>
<div class="page-heading"><div><h1>Administration des registres</h1><p>Choisissez l’agriculteur dont vous souhaitez gérer les récoltes. Les comptes viennent du module Utilisateurs.</p></div></div>
<section class="panel"><h2>Agriculteurs</h2>
    <?php if (!$agriculteurs): ?>
        <p class="empty">Aucun compte agriculteur actif.</p>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($agriculteurs as $a): ?>
                <li><div><strong><?= e($a['nom']) ?></strong><br><small><?= e($a['email']) ?></small></div>
                    <a class="button secondary" href="index.php?page=accueil&amp;owner=<?= (int) $a['id'] ?>">Gérer le registre</a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
