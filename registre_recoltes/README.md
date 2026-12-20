# TERRAQ – Module « Registre des récoltes »

Le carnet de récoltes de l'agriculteur : pour chaque pesée, la **culture**, la **parcelle**, la **date** et le **poids**, classés par **catégorie**.

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `FrontOffice/models/` : `Categorie.php`, `Recolte.php` | réutilise `FrontOffice/models/` |
| **Vue** | `FrontOffice/views/` : `layout`, `pages/` (`accueil`, `registre`, `recolte`, `fiche`, `categories`, `categorie`), `includes/`, `assets/` | `BackOffice/views/` : `layout`, `pages/admin`, `includes/` (`sidebar`, `topbar`) + les pages de `FrontOffice/views/pages/` |
| **Contrôleur** | `FrontOffice/controllers/` : `RegistreController.php` (PDO, validation, règles métier), `EspaceController.php` (formulaires et données des pages) | `BackOffice/controllers/AdministrationController.php` + les contrôleurs du FrontOffice |

- Points d'entrée (routeurs `?page=`) : `FrontOffice/index.php` et `BackOffice/index.php` · configuration : `config.php`
- L'ancienne adresse `index.php` (racine du module) redirige vers le bon routeur.
- **Entités liées par jointure** : **Catégorie** (1) → **Récolte** (N), clé étrangère `recolte.categorie_id` → `categorie_recolte.id`
- Base de données : `terraq_recoltes` (script `database/terraq_recoltes.sql`)
- **Auteur** : Ahmed Mhadhbi (`AhmedMT02`) — preuves dans l'historique : `356c4cf` (envoi, rendement des récoltes, 06/12) et `0dd0fed` (pull request #25 `feat/rendement-recoltes`) ; intégration dans TERRAQ : `f92083f`, `4060c4d`.

## BackOffice : comment il réutilise les vues

L'administrateur **choisit un agriculteur**, puis fait le **CRUD complet de son registre** (catégories et récoltes) avec les **mêmes vues** que l'agriculteur : `FrontOffice/views/pages/`. On n'a donc qu'un seul formulaire et une seule validation à maintenir.

- **Contrôle du rôle ADMIN** : fait à chaque page par `BackOffice/index.php` **et** par `AdministrationController` (`terraqExigerRole`). Un autre rôle voit la page 403.
- **Registre choisi** : `?owner=` dans l'adresse, accepté seulement si c'est un agriculteur actif ; sinon on revient à la liste. Le FrontOffice, lui, n'ouvre que le registre du compte connecté.
- **Propre au BackOffice** : la page `pages/admin.php` (liste des agriculteurs), le `layout.php`, le menu `includes/sidebar.php` et le fil d'Ariane `includes/topbar.php`.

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

- **JavaScript** : `FrontOffice/views/assets/js/validation.js` (règles dans `data-rules` : required, min, max, date, notfuture, poids).
- **PHP** : `validerRecolte()` et `validerCategorie()` dans `FrontOffice/controllers/RegistreController.php` (les mêmes règles, toujours vérifiées côté serveur).

## Sécurité

Connexion commune (session TERRAQ), contrôle du rôle à chaque page, jeton **CSRF** sur chaque formulaire POST, requêtes préparées **PDO**, échappement `htmlspecialchars` (`e()`), chaque requête limitée au propriétaire du registre (`utilisateur_id`).

## Arborescence

```
registre_recoltes/
├── index.php                      ← ancienne adresse : redirige vers FrontOffice/ ou BackOffice/
├── config.php                     ← PDO Singleton, session commune, fonctions utiles, CSRF
├── database/terraq_recoltes.sql   ← création de la base + données de démonstration
├── FrontOffice/                   ← « Mon registre » (agriculteur)
│   ├── index.php                  ← routeur ?page=accueil | registre | recolte | fiche | categories | categorie
│   ├── controllers/               ← C : RegistreController, EspaceController
│   ├── models/                    ← M : Categorie, Recolte (attributs privés, getters/setters)
│   └── views/                     ← V : layout, pages/ (partagées avec le BackOffice)
│       ├── includes/              ← head, sidebar, topbar, flash, scripts (atelier Template)
│       └── assets/                ← css/registre.css, js/validation.js
└── BackOffice/                    ← administrateur
    ├── index.php                  ← routeur ?page=admin, puis les mêmes pages avec &owner=
    ├── controllers/               ← C : AdministrationController
    └── views/                     ← V : layout, pages/admin, includes/ (sidebar, topbar)
```

## Lancer le module

1. Importer `database/terraq_recoltes.sql` (ou le script commun `database/terraq_integration.sql`).
2. Se connecter avec un compte **Agriculteur** (ex. `ahmed@terraq.tn`) ou **Administrateur** (`admin@terraq.tn`) du module Utilisateurs.
3. Ouvrir `registre_recoltes/` depuis le portail TERRAQ.
