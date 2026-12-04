<aside class="admin-sidebar">
    <a class="brand" href="<?= e(url('dashboard')) ?>">🌿 <span>Administration</span></a>
    <?php require_once __DIR__ . '/../../../../assets/terraq.php'; terraqLienPortail(); ?>
    <nav>
        <a href="<?= e(url('dashboard')) ?>">Vue générale</a>
        <a href="<?= e(terraqUrl('gestion_utilisateurs/BackOffice/index.php')) ?>">Gestion des utilisateurs ↗</a>
        <a href="<?= e(url('exploitations')) ?>">Exploitations</a>
        <a href="<?= e(url('parcelles')) ?>">Parcelles</a>
        <a href="<?= e(url('reports','statistics')) ?>">Statistiques</a>
        <a href="<?= e(url('reports','recommendations')) ?>">Recommandations</a>
        <a href="repair_database.php">Vérifier / réparer la base</a>
    </nav>
    <div class="sidebar-bottom"><span>Connecté : <?= e(currentUser()['name'] ?? 'Administrateur') ?></span></div>
</aside>
