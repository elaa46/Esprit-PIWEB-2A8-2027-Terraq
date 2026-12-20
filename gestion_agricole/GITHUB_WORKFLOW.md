# Workflow Git et GitHub Projects

## Avant de commencer

- Utiliser le dépôt existant du groupe et vérifier qu'il respecte le nom exact imposé par l'enseignante.
- Vérifier que tous les membres réels du groupe sont collaborateurs.
- Utiliser le GitHub Project (Board) déjà associé au dépôt, avec les colonnes `Todo`, `In Progress`, `Review`, `Done`.
- Inviter les tuteurs et vérifier la visibilité du board selon les consignes du cours et les règles de confidentialité.

## Branches

- `main` : version validée et stable.
- `develop` : intégration de l'équipe si votre groupe utilise cette stratégie.
- `feature/user-auth`, `feature/exploitation-crud`, `feature/parcelle-crud`, etc. : une branche par tâche.

## Commits conseillés

- `feat(auth): add farmer registration and login`
- `feat(users): implement user CRUD and role checks`
- `feat(exploitations): complete CRUD and validation`
- `feat(parcelles): complete CRUD and surface rules`
- `feat(validation): add form and business rule checks`
- `feat(reports): add statistics and soil suggestions`
- `docs: add UML diagrams and setup guide`

Chaque membre doit utiliser son propre compte GitHub et faire ses commits lui-même. Ne partagez pas vos identifiants.

## Pull Request

1. Partir de la branche d'intégration à jour.
2. Créer une branche dédiée.
3. Faire des commits courts et explicites.
4. Pousser la branche.
5. Ouvrir une Pull Request, associer l'issue et demander une revue.
6. Tester avant de fusionner.
7. Supprimer la branche après fusion.

## Validation sur une seule machine

- Importer `database/gestion_agricole.sql` une seule fois dans la base convenue.
- Vérifier `config/Database.php`.
- Tester les parcours Admin et Agriculteur.
- Tester les accès interdits, formulaires invalides, CSRF et règles de surface.
- Faire un dernier test sur la machine qui sera utilisée pendant la validation.

## Project Board

`GITHUB_PROJECT_TASKS.csv` liste les tâches alignées sur la séance notée : CRUD des deux entités, jointure, validation, règles métier, tests, commits et Project Board. Ce fichier est une aide de suivi : il ne modifie pas le board GitHub réel.
