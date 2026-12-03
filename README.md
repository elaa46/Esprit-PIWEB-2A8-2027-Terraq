# TERRAQ – Plateforme agricole (marché paysan en ligne)

> **Esprit-PIWEB-2A8-2027-Terraq** · Developed at **Esprit School of Engineering – Tunisia** · Academic Year 2026–2027 · PHP 8, MySQL, PDO, MVC, JavaScript

## Overview

This project was developed as part of the **PIWEB – Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

TERRAQ relie les agriculteurs tunisiens et les clients : un catalogue de produits de saison, une boutique en ligne avec panier et commandes, et une gestion complète des comptes et des rôles. Chaque module a un **FrontOffice** (site public) et un **BackOffice** (administration), organisés en **MVC** et écrits en **PHP orienté objet** avec **PDO**.

## Features

| Module | Dossier | Entités liées par jointure | Base de données |
|--------|---------|----------------------------|-----------------|
| Catalogue | [`produit_et_categorie/`](produit_et_categorie/) | **Catégorie** (1) → **Produit** (N) | `terraq_catalogue` |
| Boutique | [`vente_et_ecommerce/`](vente_et_ecommerce/) | **Commande / E-Commerce** (1) → **Vente** (N) | `terraq_market` |
| Utilisateurs | [`gestion_utilisateurs/`](gestion_utilisateurs/) | **Rôle** (1) → **Utilisateur** (N), Rôle (N) ↔ Permission (N) | `terraq_utilisateurs` |

Dans chaque module :
- **CRUD complet** des deux entités liées, côté BackOffice ;
- **contrôle de saisie** en JavaScript (`data-rules`) **et** en PHP (méthodes `valider...()` des contrôleurs) ;
- **règles métier** simples et avancées (stock, totaux recalculés, livraison gratuite dès 100 DT, transactions, validation des comptes…) ;
- **sessions et sécurité** : `password_hash` / `password_verify`, rôles, page 403, jeton CSRF, cookies HttpOnly + SameSite, expiration de session, requêtes préparées PDO, échappement `htmlspecialchars`, en-têtes de sécurité.

Le détail de chaque module est dans son propre README.

## Tech Stack

### Frontend
- HTML5, CSS3 (animations, design inspiré de Dribbble)
- JavaScript (validation des formulaires, panier AJAX avec `fetch`)
- Google Fonts

### Backend
- PHP 8 orienté objet (classes, encapsulation, héritage, Singleton)
- Architecture MVC, routeur `index.php?page=` pour le BackOffice
- MySQL / MariaDB avec **PDO** (requêtes préparées)
- XAMPP (Apache + MySQL + phpMyAdmin)

## Architecture

```
Esprit-PIWEB-2A8-2027-Terraq/
├── docs/diagrammes/           ← diagrammes UML (cas d'utilisation, classes)
├── produit_et_categorie/      ← module Catalogue
├── vente_et_ecommerce/        ← module Boutique
└── gestion_utilisateurs/      ← module Utilisateurs

Chaque module :
├── config.php                 ← connexion PDO (Singleton), session sécurisée, constantes
├── index.php                  ← redirige vers le FrontOffice
├── database/*.sql             ← script de création + données de démonstration
├── FrontOffice/
│   ├── models/                ← M : classes (attributs privés, getters/setters)
│   ├── controllers/           ← C : SQL avec PDO, validation, règles métier
│   └── views/                 ← V : pages, includes/ (head, navbar, footer…), assets/
└── BackOffice/
    ├── index.php + routes.php ← point d'entrée unique ?page=...
    ├── helpers.php
    ├── controllers/           ← Controller (parent : rôle admin, render) + contrôleurs
    └── views/                 ← layout.php + partials/ + pages/ + assets/
```

### Diagrammes UML

Les diagrammes de **cas d'utilisation** et de **classes** sont dans [`docs/diagrammes/`](docs/diagrammes/) :

![Cas d'utilisation](docs/diagrammes/cas_utilisation.png)

![Diagramme de classes](docs/diagrammes/diagramme_classes.png)

## Contributors

| Membre | Module | Branche Git |
|--------|--------|-------------|
| *(à compléter)* | produit_et_categorie | `feature/catalogue` |
| *(à compléter)* | vente_et_ecommerce | `feature/vente-ecommerce` |
| *(à compléter)* | gestion_utilisateurs | `feature/utilisateurs` |

Les tâches sont suivies dans le **GitHub Project Board** : [TERRAQ – Project Board (PIWEB 2A8)](https://github.com/users/elaa46/projects/2) (Todo → In Progress → Done). Chaque tâche est une issue du dépôt.

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
PIWEB – Projet Technologies Web – 2A8 | 2026–2027

## Getting Started

1. Installer **XAMPP** et démarrer **Apache** et **MySQL**.
2. Cloner le dépôt dans `C:\xampp\htdocs\` :
   ```bash
   git clone https://github.com/elaa46/Esprit-PIWEB-2A8-2027-Terraq.git
   ```
3. Ouvrir `http://localhost/phpmyadmin` → **Importer** les trois fichiers SQL :
   `produit_et_categorie/database/terraq_catalogue.sql`, `vente_et_ecommerce/database/terraq_market.sql`, `gestion_utilisateurs/database/terraq_utilisateurs.sql`.
4. Ouvrir dans le navigateur :
   - `http://localhost/Esprit-PIWEB-2A8-2027-Terraq/produit_et_categorie/`
   - `http://localhost/Esprit-PIWEB-2A8-2027-Terraq/vente_et_ecommerce/`
   - `http://localhost/Esprit-PIWEB-2A8-2027-Terraq/gestion_utilisateurs/`

Les comptes de démonstration (admin et user) sont indiqués dans le README de chaque module.

## Acknowledgments

Merci à nos enseignants et tuteurs du module Projet Technologies Web de **Esprit School of Engineering** pour les ateliers (Intégration de template, Sessions et Sécurité) et le suivi hebdomadaire.
