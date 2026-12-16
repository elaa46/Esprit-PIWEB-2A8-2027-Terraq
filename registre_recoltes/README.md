# TERRAQ – Module « Registre des récoltes »

Le carnet de récoltes de l'agriculteur : pour chaque pesée, la **culture**, la **parcelle**, la **date** et le **poids**, classés par **catégorie**.

## Architecture MVC

| Couche | Dossier | Fichiers principaux |
|--------|---------|---------------------|
| **Modèle** | `models/` | `Categorie.php`, `Recolte.php`, `Registre.php` |
| **Vue** | `views/` | `views/pages/` (`accueil`, `registre`, `recolte`, `fiche`, `categories`, `categorie`, `admin`), `views/includes/`, `views/assets/` |
| **Contrôleur** | `controllers/` | `RegistreController.php` |

- Point d'entrée (routeur) : `index.php?page=...` · configuration : `config.php`
- **Entités liées par jointure** : **Catégorie** (1) → **Récolte** (N), clé étrangère `recolte.categorie_id` → `categorie_recolte.id`
- Base de données : `terraq_recoltes` (script `database/terraq_recoltes.sql`)
- **Auteur** : Ahmed Mhadhbi (`AhmedMT02`) — preuves dans l'historique : `356c4cf` (envoi, rendement des récoltes, 06/12) et `0dd0fed` (pull request #25 `feat/rendement-recoltes`) ; intégration dans TERRAQ : `f92083f`, `4060c4d`.

## Les deux entités (jointure)

| Catégorie (`categorie_recolte`) | Récolte (`recolte`) |
|---|---|
| id, utilisateur_id, nom | id, utilisateur_id, **categorie_id (clé étrangère)**, culture, parcelle, date_recolte, poids, notes |

- Relation **1 catégorie → N récoltes** (`ON DELETE RESTRICT`).
- Jointures : `INNER JOIN` pour afficher chaque récolte avec le nom de sa catégorie, `LEFT JOIN + GROUP BY` pour compter les récoltes et faire le bilan.

## Fonctionnalités

| Espace | Qui ? | Ce qu'on peut faire |
|---|---|---|
| **FrontOffice** « Mon registre » | rôle **Agriculteur** | CRUD de ses catégories et de ses récoltes, recherche, filtre par catégorie, tri |
| **BackOffice** « Administration » | rôle **Administrateur** | choisir un agriculteur et gérer (CRUD) son registre |

Les comptes et les rôles viennent du **module Utilisateurs** (connexion commune à tout TERRAQ) : ce module n'a plus sa propre table d'utilisateurs.

## Règles métier

- **Simples** : culture et parcelle de 2 à 100 caractères ; poids > 0 avec 2 décimales au maximum ; date valide et **pas dans le futur** ; une catégorie appartient à un seul registre et son nom est **unique** dans ce registre ; on ne peut pas **supprimer une catégorie qui contient des récoltes**.
- **Avancée** : **bilan par catégorie** sur la page d'accueil (poids total, nombre de récoltes, **part en %** du poids total et date de la dernière récolte).

## Contrôle de saisie

- **JavaScript** : `views/assets/js/validation.js` (règles dans `data-rules` : required, min, max, date, notfuture, poids).
- **PHP** : `validerRecolte()` et `validerCategorie()` dans `controllers/RegistreController.php` (les mêmes règles, toujours vérifiées côté serveur).

## Sécurité

Connexion commune (session TERRAQ), contrôle du rôle à chaque page, jeton **CSRF** sur chaque formulaire POST, requêtes préparées **PDO**, échappement `htmlspecialchars` (`e()`), chaque requête limitée au propriétaire du registre (`utilisateur_id`).

## Architecture (MVC)

```
registre_recoltes/
├── index.php                      ← point d'entrée unique (routeur ?page=)
├── config.php                     ← PDO Singleton, session commune, fonctions utiles, CSRF
├── database/terraq_recoltes.sql   ← création de la base + données de démonstration
├── models/Categorie.php, Recolte.php        ← M : classes (attributs privés, getters/setters)
├── controllers/RegistreController.php       ← C : requêtes PDO, validation, règles métier
└── views/
    ├── layout.php                 ← assemble les parties communes
    ├── includes/                  ← head, sidebar, topbar, flash, scripts (atelier Template)
    ├── pages/                     ← accueil, registre, recolte, fiche, categories, categorie, admin
    └── assets/css/registre.css, assets/js/validation.js
```

## Lancer le module

1. Importer `database/terraq_recoltes.sql` (ou le script commun `database/terraq_integration.sql`).
2. Se connecter avec un compte **Agriculteur** (ex. `ahmed@terraq.tn`) ou **Administrateur** (`admin@terraq.tn`) du module Utilisateurs.
3. Ouvrir `registre_recoltes/` depuis le portail TERRAQ.
