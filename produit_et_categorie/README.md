# TERRAQ – Module Produits & Catégories

> Dépôt : `Esprit-PIWEB-2A8-2027-Terraq` — *Developed at Esprit School of Engineering – Tunisia · Academic Year 2026–2027 · PHP, MySQL, JavaScript*
>
> Topics : `esprit-school-of-engineering` `academic-project` `esprit-piweb` `2026-2027` `php` `mvc`

## Architecture MVC

| Couche | Dossier | Fichiers principaux |
|--------|---------|---------------------|
| **Modèle** | `FrontOffice/models/` | `Produit.php`, `Categorie.php`, `UserModel.php` |
| **Vue** | `FrontOffice/views/` et `BackOffice/views/` | FrontOffice : `produits.php`, `produit.php`, `categories.php`, `categorie.php`, `favoris.php` · BackOffice : `pages/produits.php`, `pages/produit-form.php`, `pages/categories.php`, `pages/categorie-form.php`, `pages/dashboard.php` |
| **Contrôleur** | `FrontOffice/controllers/` et `BackOffice/controllers/` | `ProduitController.php`, `CategorieController.php`, `FavorisController.php`, `AuthController.php` · `ProduitAdminController.php`, `CategorieAdminController.php`, `DashboardController.php` |

- Points d'entrée : `index.php` (FrontOffice) et `BackOffice/index.php` · configuration : `config.php` · API JSON en lecture seule : `api.php`
- **Entités liées par jointure** : **Catégorie** (1) → **Produit** (N), clé étrangère `produit.idCategorie` → `categorie.idCategorie`
- Base de données : `terraq_catalogue` (script `database/terraq_catalogue.sql`)
- **Auteur** : Rayen Rabie (`rayen20007`) — preuves dans l'historique : `3110e2d` et `1956aa6` (envoi du module, 30/11) ; intégration dans TERRAQ : `04d5269`.

## Table des matières
- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Acknowledgments](#acknowledgments)

## Overview

This project was developed as part of the **Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

TERRAQ est une plateforme web qui aide les agriculteurs tunisiens à présenter et vendre leur récolte. Ce module gère le **catalogue** : deux entités liées par une jointure, **Catégorie** (1) → **Produit** (N), avec un FrontOffice public et un BackOffice d'administration.

## Features

**FrontOffice** (`FrontOffice/views/`)
- `index.php` : accueil, catégories, produits de saison du mois, nouveautés
- `categories.php`, `categorie.php?id=` : les catégories et leurs produits
- `produits.php` : catalogue (recherche, filtre catégorie / bio / saison, tri)
- `produit.php?id=` : fiche produit + calendrier de saison + produits similaires
- `inscription.php`, `connexion.php`, `mon-espace.php`, `deconnexion.php` : comptes (rôle `user`)
- `403.php`, `404.php`

**BackOffice** (`BackOffice/index.php?page=...`, réservé au rôle `admin`)
- `dashboard` : chiffres clés, produits par catégorie, % bio et de saison, stock faible
- CRUD **catégories** : `categories`, `categorie-ajouter`, `categorie-modifier`, `categorie-supprimer`
- CRUD **produits** : `produits`, `produit-ajouter`, `produit-modifier`, `produit-supprimer`, `produit-visibilite`
- Upload d'image (JPG/PNG/WEBP, 2 Mo, vrai type vérifié) ou choix dans la galerie

### Règles métier

**Simples** : nom de catégorie unique ; prix > 0 ; stock entier ≥ 0 ; unité dans une liste ; la catégorie choisie doit exister.

**Avancées**
- Une catégorie qui contient encore des produits **ne peut pas être supprimée** (`ON DELETE RESTRICT` + message clair).
- **Saison** de chaque produit (mois de début / fin, même à cheval sur deux années) : filtre « de saison », calendrier, statistiques.
- **Alerte stock faible** (≤ 10) sur le tableau de bord ; produits masqués du site sans être supprimés.

### Fonctionnalité avancée : favoris
- Sur la fiche d'un produit, le bouton **« Ajouter aux favoris »** (☆) garde le produit ; un 2e clic le retire.
- Le menu affiche **Favoris (n)** et la page `favoris.php` montre tous les produits gardés.
- Les favoris sont rangés dans la **session** (pas besoin de compte ni de nouvelle table).
- Règle métier : **10 favoris maximum** ; seuls les produits visibles s'affichent.
- Code : `FrontOffice/controllers/FavorisController.php` (méthodes `liste()`, `contient()`, `basculer()`, `produits()`).

### Sécurité et sessions (atelier « Sessions et Sécurité »)

| Protection | Où dans le code |
|-----------|-----------------|
| Mots de passe hachés (`password_hash` / `password_verify`) | `AuthController` |
| Injection SQL : requêtes préparées PDO | tous les contrôleurs |
| XSS : `htmlspecialchars` via `e()` + en-tête `Content-Security-Policy` | `config.php`, toutes les vues |
| CSRF : jeton secret dans chaque formulaire POST, vérifié avec `hash_equals` | `AuthController::getCsrfToken()` / `verifyCsrfToken()` |
| Session : `use_strict_mode`, cookie `HttpOnly` + `SameSite`, nom propre au module | `config.php` → `demarrerSession()` |
| Fixation de session : `session_regenerate_id(true)` à la connexion | `AuthController::login()` |
| Expiration après 30 min d'inactivité | `config.php` |
| Contrôle du rôle à **chaque** page de l'administration (erreur 403 sinon) | `BackOffice/controllers/Controller.php` |
| Rôle forcé à `user` à l'inscription (pas d'auto-promotion admin) | `AuthController::register()` |
| En-têtes `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` | `config.php` → `entetesSecurite()` |

### Contrôle de saisie
- **JavaScript** : chaque champ déclare ses règles (`data-rules="required|email|min:3"`), l'erreur s'affiche sous le champ.
- **PHP** : les mêmes règles sont revérifiées dans les **contrôleurs** (le JavaScript peut être désactivé).

## Tech Stack

### Frontend
- HTML5, CSS3 (variables, Flexbox, Grid, animations `@keyframes`, `prefers-reduced-motion`)
- JavaScript (sans framework) : contrôle de saisie `data-rules`, animations au défilement, AJAX (`fetch`)
- Polices Google Fonts : Plus Jakarta Sans + DM Sans

### Backend
- PHP 8 en **programmation orientée objet** (modèles + contrôleurs)
- Architecture **MVC** (FrontOffice / BackOffice, `includes/`, `partials/`, `layout.php`)
- **PDO** pour toutes les requêtes (requêtes préparées natives, `ATTR_EMULATE_PREPARES = false`)
- MySQL / MariaDB (XAMPP)

## Architecture

Organisation imposée par l'atelier **« Intégration Template »** (Front Office : `includes/` ; Back Office : `partials/` + `layout.php` + point d'entrée unique `index.php?page=`) et l'atelier **« Sessions et Sécurité »** (modèles = attributs + getters/setters + `fromArray()` ; toute la logique dans les contrôleurs).

```
produit_et_categorie/
├── config.php                     PDO (Singleton) + session sécurisée + en-têtes + fonctions utiles
├── database/terraq_catalogue.sql  tables categorie, produit, users + données de démo
├── FrontOffice/
│   ├── models/                    Categorie, Produit, UserModel (attributs + getters/setters + fromArray)
│   ├── controllers/               CategorieController, ProduitController, AuthController
│   └── views/
│       ├── includes/              head, spinner, navbar ($currentPage), footer (+ retour en haut), scripts, icons, carte-produit
│       ├── assets/                css/, js/ (main.js, validation.js), img/
│       └── index, categories, categorie, produits, produit, inscription, connexion, mon-espace, deconnexion, 403, 404
└── BackOffice/
    ├── index.php                  point d'entrée unique : ?page=...
    ├── routes.php                 page => [Contrôleur, méthode]
    ├── helpers.php                isActive(), url(), erreurChamp()
    ├── controllers/               Controller (render + contrôle d'accès), Signin, Dashboard, CategorieAdmin, ProduitAdmin
    └── views/
        ├── layout.php             head + sidebar + header + $content + footer + scripts
        ├── partials/              head (+ preloader), sidebar, header, footer, scripts
        ├── pages/                 dashboard, categories, categorie-form, produits, produit-form, signin
        └── assets/                css/admin-style.css, js/admin.js
```

## Contributors

| Membre | Partie | Branche Git |
|--------|--------|-------------|
| *(à compléter)* | produit_et_categorie | `feature/...` |

Les tâches de chaque membre sont suivies dans le **GitHub Project Board** du dépôt (À faire → En cours → En revue → Terminé).

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
Projet Technologies Web – 2A | 2026–2027

## Getting Started

1. Installez **XAMPP** (PHP 8 + MySQL/MariaDB) et démarrez **Apache** et **MySQL**.
2. Clonez le dépôt dans `C:\xampp\htdocs\` :
   ```bash
   git clone https://github.com/elaa46/Esprit-PIWEB-2A8-2027-Terraq.git
   ```
3. Ouvrez phpMyAdmin (http://localhost/phpmyadmin) → **Importer** → `database/terraq_catalogue.sql`.
4. Si votre MySQL a un mot de passe, modifiez-le dans `config.php` (méthode `config::getConnexion()`).
5. Ouvrez le site (l'adresse s'adapte toute seule au dossier, grâce à `calculerBaseUrl()` dans `config.php`) :
   - FrontOffice : `http://localhost/<dossier>/produit_et_categorie/`
   - BackOffice : `http://localhost/<dossier>/produit_et_categorie/BackOffice/index.php`

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Administrateur (BackOffice) | admin@terraq.tn | Admin@2026 |
| Utilisateur (FrontOffice) | user@terraq.tn | User@2026 |

Pour remettre les données à zéro : réimportez le fichier SQL.

## Acknowledgments

- Ateliers « Intégration Template » et « Sessions et Sécurité » du module Projet Technologies Web 2A – Esprit School of Engineering.
- Photos : [Unsplash](https://unsplash.com) (licence libre).
