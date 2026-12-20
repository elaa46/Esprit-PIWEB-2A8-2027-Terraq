# Gestion Agricole — Esprit School of Engineering

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `FrontOffice/models/` : `Exploitation.php`, `Parcelle.php`, `User.php` | réutilise `FrontOffice/models/` |
| **Vue** | `FrontOffice/views/` : `layout`, `dashboard/`, `exploitations/`, `parcelles/`, `reports/`, `auth/`, `includes/` (en-tête, menu), `assets/` (CSS, JS) | `BackOffice/views/` : `layout`, `dashboard/`, `exploitations/`, `parcelles/`, `reports/`, `users/`, `includes/` (menu latéral) |
| **Contrôleur** | `FrontOffice/controllers/` : `ExploitationController.php`, `ParcelleController.php`, `DashboardController.php`, `ReportsController.php`, `AuthController.php` | `BackOffice/controllers/` : `DashboardAdminController.php`, `UserController.php` + les contrôleurs du FrontOffice |

- Points d'entrée : `FrontOffice/index.php` et `BackOffice/index.php` (l'ancienne adresse `index.php` y redirige) · `config.php` et `config/` : session commune, connexion à la base, fonctions, routage commun (`routeur.php`)
- **Entités liées par jointure** : **Exploitation** (1) → **Parcelle** (N), clé étrangère `parcelle.exploitation_id` → `exploitation.id`
- Base de données : `gestion_agricole` (script `database/gestion_agricole.sql`)
- **Auteur** : Rayen Chihaoui (`rayenchihaoui7`) — preuves dans l'historique : `38f0206` (envoi du module, 02/12), `a06bad6` (description de la tâche, 07/12) ; intégration dans TERRAQ : `f92083f`.

## BackOffice : comment il fonctionne

- **Contrôle du rôle ADMIN** : fait à chaque page par `BackOffice/index.php` (`terraqExigerRole`). Un administrateur qui ouvre le FrontOffice est envoyé sur la même page du BackOffice.
- **Une seule logique métier** : les contrôleurs `ExploitationController` et `ParcelleController` sont communs. Un agriculteur ne voit que ses exploitations ; l'administrateur gère celles de tous les agriculteurs et choisit le propriétaire.
- **Vues séparées** : `renderFarmerView()` affiche les vues du FrontOffice, `render()` celles du BackOffice.

## Overview

Gestion Agricole est une application web pédagogique développée dans le contexte de **Esprit School of Engineering**. Elle aide un agriculteur à organiser une exploitation en plusieurs parcelles et à consulter, pour chacune, la culture, la surface, le périmètre et le type de sol. L'application comprend aussi la gestion des utilisateurs, l'authentification et deux rôles : administrateur et agriculteur.

## Features

- CRUD Utilisateurs, Exploitations et Parcelles.
- Relation 1-N entre User et Exploitation, puis entre Exploitation et Parcelle.
- Requête SQL JOIN pour afficher les parcelles avec leur exploitation.
- Architecture MVC simplifiée : FrontOffice/ et BackOffice/ (models, views, controllers), config/.
- Connexion, inscription agriculteur, déconnexion et rôles.
- Sessions sécurisées, jetons CSRF, validation serveur et JavaScript.
- Contrôle de la surface disponible et alertes à 10 %.
- Statistiques par culture et type de sol.
- Suggestions indicatives de cultures à étudier selon le type de sol.

## Tech Stack Frontend

- HTML5 sémantique
- CSS3 responsive
- JavaScript natif pour validation et confirmations

## Tech Stack Backend

- PHP 8.1 ou supérieur
- MariaDB 10.4+ (compatible avec XAMPP PHP 8.2 / MariaDB 10.4) ou MySQL 8.0.16+
- PDO avec requêtes préparées
- Sessions PHP, `password_hash()` et `password_verify()`

## Database schema

- `users` : comptes, adresses e-mail uniques, hash de mot de passe et rôle (`admin` ou `agriculteur`).
- `exploitation` : ferme agricole, propriétaire via `user_id`.
- `parcelle` : parcelle agricole, exploitation associée via `exploitation_id`.
- Cardinalités : `users` 1—N `exploitation`, puis `exploitation` 1—N `parcelle`.
- Le SQL ne crée aucun compte ni mot de passe par défaut : le premier administrateur est créé dans `setup.php`.

## Architecture

- `FrontOffice/views/` : pages de l'agriculteur, éléments communs (`includes/`) et fichiers CSS/JavaScript (`assets/`). `BackOffice/views/` : pages de l'administrateur.
- `FrontOffice/controllers/` et `BackOffice/controllers/` : traitement des actions, validation, règles métiers et requêtes PDO.
- `FrontOffice/models/` : objets métier POO avec attributs privés, getters et setters. Conformément au workshop du cours, les requêtes SQL sont exécutées dans les contrôleurs.
- `config/` : connexion à la base, initialisation des sessions et fonctions communes.
- Les fichiers de démarrage (`index.php`, `setup.php`, `repair_database.php`, `check_installation.php`) et la documentation (`README.md`, `DIAGRAMMES.md`, etc.) restent à la racine du projet.

## Intégration TERRAQ (compte commun)

- La connexion et l'inscription se font dans le **module Utilisateurs** (un seul compte pour tout TERRAQ). Rôles acceptés : **Agriculteur** (FrontOffice : ses exploitations et parcelles) et **Administrateur** (BackOffice).
- Le compte commun est relié à la table `users` de ce module **par l'e-mail** (`lierCompteTerraq()` dans `config/helpers.php`) : la clé étrangère `exploitation.user_id` reste valable.
- La gestion des comptes (CRUD, rôles) est faite par le BackOffice du module Utilisateurs (le menu « Gestion des utilisateurs » y renvoie). `setup.php` n'est plus nécessaire.

## Installation and Configuration (XAMPP / Windows)

1. Installez XAMPP avec PHP 8.1+ et MariaDB/MySQL. Vérifiez que les extensions `pdo_mysql` et `mbstring` sont activées.
2. Extrayez le ZIP complet. Le fichier `INSTALLER_XAMPP.bat` doit se trouver au même niveau que le dossier `gestion_agricole`.
3. Démarrez Apache et MySQL dans XAMPP.
4. **Sauvegardez l'ancienne base** depuis phpMyAdmin > Exporter si elle contient des données à conserver.
5. Lancez `INSTALLER_XAMPP.bat`. Le script copie le projet dans `C:\xampp\htdocs\gestion_agricole` et conserve une sauvegarde de l’ancien dossier de l’application. Il ne supprime ni ne réinitialise la base MySQL.
6. Pour une première installation uniquement, ouvrez phpMyAdmin (`http://localhost/phpmyadmin`), sélectionnez/créez `gestion_agricole`, puis importez `database/gestion_agricole.sql`. Ce script supprime les anciennes tables du module (y compris l'ancien nom `parcelles`) et recrée le schéma complet.
7. Vérifiez les paramètres dans `config/Database.php` (par défaut : `127.0.0.1`, base `gestion_agricole`, utilisateur `root`, mot de passe vide).
8. Ouvrez `http://localhost/gestion_agricole/check_installation.php`. Les trois tables, les colonnes obligatoires et les clés étrangères doivent toutes afficher `OK`.
9. Ouvrez `http://localhost/gestion_agricole/setup.php` et créez le premier administrateur avec vos propres identifiants. Aucun mot de passe par défaut n'est fourni. Cette page se verrouille automatiquement dès qu'un compte existe.
10. Connectez-vous à `http://localhost/gestion_agricole/`.
11. Créez un compte agriculteur via « Inscription » ou depuis l’espace administrateur.

## Execution and Demonstration

1. Se connecter comme administrateur.
2. Créer un utilisateur agriculteur.
3. Créer une exploitation de 2 000 m² pour ce compte.
4. Se déconnecter et se connecter avec le compte agriculteur.
5. Ajouter une parcelle fraises de 500 m² et une parcelle tomates de 800 m².
6. Vérifier la jointure dans la liste des parcelles : le nom de l'exploitation apparaît.
7. Essayer d'ajouter une parcelle de 900 m² : l'application doit la refuser, car 500 + 800 + 900 = 2 200 m².
8. Consulter statistiques, alertes de surface et suggestions de cultures.
9. Se reconnecter comme administrateur et vérifier les droits d'accès et la gestion des utilisateurs.

## Contributors

À compléter par les membres réels du groupe avant remise :

| Name | GitHub username | Contribution |
|---|---|---|
| [Nom du membre 1] | [username] | [module / tâches réelles] |
| [Nom du membre 2] | [username] | [module / tâches réelles] |
| [Nom du membre 3] | [username] | [module / tâches réelles] |

Ne déclarez que des contributions effectivement réalisées et visibles dans l'historique Git.

## Academic Context

Projet académique réalisé pour les séances de coaching/validation autour de PHP, MVC, POO, PDO, CRUD, relations SQL, validation de saisie, sécurité, sessions et collaboration Git/GitHub à **Esprit School of Engineering**. Les règles agricoles avancées présentées dans ce projet sont des aides pédagogiques, pas des recommandations agronomiques professionnelles.

## Acknowledgments

Merci à l'équipe pédagogique et aux encadrants pour les consignes, les workshops et les séances de coaching qui ont guidé la conception du projet.

## Séance notée : CRUD, validation et règles métier

Le module choisi pour la validation est le CRUD des entités liées `Exploitation` et `Parcelle` dans le Back Office et le Front Office. Les formulaires sont contrôlés en HTML/JavaScript et côté serveur PHP. Les règles métier empêchent les surfaces non positives, le dépassement de la surface totale, l'accès d'un agriculteur aux données d'un autre et la suppression d'une exploitation contenant encore des parcelles.

Consultez **[VALIDATION_SEANCE_CRUD.md](VALIDATION_SEANCE_CRUD.md)** pour le déroulement technique, la jointure SQL, les scénarios de démonstration, la matrice de tests, les commandes Git et la présentation orale.

## GitHub Collaboration

Consultez `GITHUB_WORKFLOW.md` et `GITHUB_PROJECT_TASKS.csv`. Le CSV liste les tâches de validation CRUD, jointure, formulaires, règles métier, tests, commits et Project Board. Le CSV ne modifie pas le board GitHub réel. Les commits, issues, collaborateurs et permissions doivent être vérifiés directement sur le dépôt du groupe.

## Security Notes

- Le premier administrateur est créé via `setup.php`; aucun mot de passe par défaut n'est livré.
- Les mots de passe sont stockés sous forme de hash.
- Les opérations POST vérifient un jeton CSRF.
- Les agriculteurs ne peuvent consulter que leurs exploitations et parcelles.
- Pour un déploiement réel, configurez HTTPS, sauvegardes, journaux d'audit, limitation persistante des tentatives et tests automatisés.


## Database reset warning

`database/gestion_agricole.sql` recreates the module schema and deletes legacy/current module tables before creating them. Export the old database first if you need its data. The XAMPP installer backs up the old application folder and does not drop or replace the MySQL database.

## Mise à niveau sûre d'une ancienne base

Si la base `gestion_agricole` existe déjà et contient les tables `users`, `exploitation` et `parcelle`, ne réimportez pas le schéma neuf si vous souhaitez conserver les données. Après avoir installé les nouveaux fichiers et vous être connecté comme administrateur, ouvrez `repair_database.php`. Cet outil local ajoute `exploitation.user_id` s'il manque, rattache les anciennes exploitations sans propriétaire au premier administrateur existant, puis vérifie/crée les clés étrangères. Il ne supprime pas les données. Rechargez ensuite `check_installation.php`.

## Local installation check

After importing the SQL file, open `http://localhost/gestion_agricole/check_installation.php`. This local-only page checks PDO connectivity, the required tables and foreign keys. Remove `check_installation.php` after a successful local check if you no longer need it.
