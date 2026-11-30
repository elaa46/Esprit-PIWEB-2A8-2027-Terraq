# TERRAQ – Module Produits & Catégories

Ce module gère deux entités : **Catégorie** et **Produit**.
Une catégorie regroupe plusieurs produits ; chaque produit appartient à une seule catégorie.
Le FrontOffice présente le catalogue, le BackOffice permet de tout gérer (CRUD).

## Lancer le module

1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. phpMyAdmin → *Importer* → `database/terraq_catalogue.sql` (base `terraq_catalogue`, 6 catégories, 19 produits).
3. Site : http://localhost/produit_et_categorie/
4. Administration : http://localhost/produit_et_categorie/BackOffice/index.php — `admin@terraq.tn` / `admin123`

## Les deux entités

| Catégorie | Produit |
|-----------|---------|
| idCategorie, nom (unique), description, image, couleur, dateCreation | idProduit, **idCategorie (clé étrangère)**, nom, description, prix, unite, stock, image, origine, moisDebut, moisFin, bio, visible, dateAjout |

- Relation **1 catégorie → N produits** (`ON DELETE RESTRICT` : on ne peut pas supprimer une catégorie qui contient des produits).
- Idée créative : chaque catégorie a une **couleur** (cartes, étiquettes, graphiques), et chaque produit a une **saison** (mois de début et de fin) affichée sous forme de calendrier.

## Fonctionnalités

**FrontOffice (`FrontOffice/views/`)**
- `index.php` : accueil, catégories, produits de saison du mois, nouveautés
- `categories.php` : toutes les catégories
- `categorie.php?id=` : une catégorie et ses produits (tri)
- `produits.php` : catalogue avec recherche, filtre par catégorie, bio, saison, tri
- `produit.php?id=` : fiche produit + calendrier de saison + produits de la même catégorie
- `404.php` : page introuvable

**BackOffice (`BackOffice/index.php?page=...`)**
- `dashboard` : chiffres clés, produits par catégorie, % bio / de saison, stock faible
- `categories`, `categorie-ajouter`, `categorie-modifier`, `categorie-supprimer`
- `produits`, `produit-ajouter`, `produit-modifier`, `produit-supprimer`, `produit-visibilite`
- Contrôle de saisie en **JavaScript** (`admin.js`, attribut `data-rules`) **et en PHP** (`valider()` dans les modèles)
- Upload d'image (JPG/PNG/WEBP, 2 Mo) ou choix dans la galerie

## Structure (MVC, comme l'atelier « Intégration Template »)

```
produit_et_categorie/
├── config.php                     connexion PDO (classe config) + fonctions utiles
├── database/terraq_catalogue.sql
├── FrontOffice/
│   ├── models/                    Categorie.php, Produit.php
│   ├── controllers/               CategorieController.php, ProduitController.php (requêtes SQL)
│   └── views/
│       ├── assets/ css, js, img
│       ├── includes/              head, spinner, navbar ($currentPage + navActive), footer (+ retour en haut), scripts
│       └── index, categories, categorie, produits, produit, 404
└── BackOffice/
    ├── index.php                  point d'entrée unique : ?page=...
    ├── routes.php                 page => [Contrôleur, méthode]
    ├── helpers.php                isActive(), url(), erreurChamp()
    ├── controllers/               Controller (render), SigninController, DashboardController,
    │                              CategorieAdminController, ProduitAdminController
    └── views/
        ├── layout.php             assemble head + sidebar + header + $content + footer + scripts
        ├── partials/              head (+ preloader), sidebar, header, footer, scripts
        ├── pages/                 dashboard, categories, categorie-form, produits, produit-form, signin
        └── assets/                css, js
```

Photos : [Unsplash](https://unsplash.com) (licence libre).
