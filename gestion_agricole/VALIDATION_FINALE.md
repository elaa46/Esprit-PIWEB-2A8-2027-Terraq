# Checklist de validation finale

Pour préparer la séance notée, consulter aussi `VALIDATION_SEANCE_CRUD.md` : explication pas à pas, jointure SQL, règles métier, scénario de démonstration, matrice de tests et commandes Git.

## Installation
- [ ] Installer/copier le dossier `gestion_agricole` dans `C:\xampp\htdocs`.
- [ ] Démarrer Apache et MySQL.
- [ ] Importer `database/gestion_agricole.sql`.
- [ ] Créer le premier administrateur via `setup.php`.

## Admin
- [ ] Connexion et déconnexion.
- [ ] CRUD utilisateurs et gestion des rôles.
- [ ] L'administrateur voit toutes les exploitations et parcelles.
- [ ] Le dernier administrateur ne peut pas être supprimé/rétrogradé.

## Agriculteur
- [ ] Inscription, connexion et déconnexion.
- [ ] CRUD de ses exploitations.
- [ ] CRUD de ses parcelles.
- [ ] Un agriculteur ne peut ni afficher ni modifier les données d'un autre agriculteur.

## Relations et règles métiers
- [ ] Une exploitation possède plusieurs parcelles (1-N).
- [ ] La liste des parcelles affiche le nom de l'exploitation via INNER JOIN.
- [ ] Surface et périmètre strictement positifs.
- [ ] Total des surfaces des parcelles inférieur ou égal à la surface de l'exploitation.
- [ ] Une exploitation contenant des parcelles ne peut pas être supprimée.
- [ ] Alerte lorsque la surface restante atteint 10 % ou moins.
- [ ] Statistiques par culture et type de sol.
- [ ] Suggestions de cultures affichées avec la réserve pédagogique.

## Sécurité et documents
- [ ] Les formulaires POST contiennent un jeton CSRF.
- [ ] Validation côté serveur et côté navigateur.
- [ ] Vérifier timeout de session et accès par rôle.
- [ ] Vérifier diagrammes, README et Contributors.
- [ ] Vérifier le board GitHub, les contributions de chaque membre, les branches et Pull Requests.
- [ ] Faire la validation finale sur une seule machine.

## Mise à niveau de l'ancienne base sans perte de données

1. Faire un export SQL de sauvegarde depuis phpMyAdmin.
2. Installer les nouveaux fichiers avec `INSTALLER_XAMPP.bat` (le script conserve l'ancien dossier et ne touche pas à la base).
3. Se connecter comme administrateur.
4. Ouvrir `repair_database.php` et lancer la migration.
5. L'outil ajoute `exploitation.user_id` si cette colonne manque, associe les exploitations historiques à l'administrateur existant, et vérifie les deux clés étrangères.
6. Vérifier que tous les contrôles sont OK dans `check_installation.php`.
7. Réattribuer ensuite les exploitations historiques aux comptes Agriculteur concernés via le Back Office si nécessaire.
