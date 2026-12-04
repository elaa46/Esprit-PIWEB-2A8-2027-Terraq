# TERRAQ – Plateforme agricole (marché paysan en ligne)

> **Esprit-PIWEB-2A8-2027-Terraq** · Developed at **Esprit School of Engineering – Tunisia** · Academic Year 2026–2027 · PHP 8, MySQL, PDO, MVC, JavaScript

## Overview

This project was developed as part of the **PIWEB – Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

TERRAQ relie les agriculteurs tunisiens et les clients : gestion des exploitations et des parcelles, pratiques durables, registre des récoltes, location de matériel, catalogue de produits, boutique en ligne, gestion des comptes et blog communautaire. Les **8 modules** de l'équipe sont **intégrés** dans ce dépôt : un **portail commun** (`index.php`), une **barre de navigation commune** et un **design commun** (mêmes couleurs, polices et composants).

## Features

| Module | Dossier | Entités liées par jointure | Base de données | Réalisé par |
|--------|---------|----------------------------|-----------------|-------------|
| Gestion des exploitations | [`gestion_agricole/`](gestion_agricole/) | **Exploitation** (1) → **Parcelle** (N) | `gestion_agricole` | rayenchihaoui7 |
| Pratiques durables | [`agriculture_durable/`](agriculture_durable/) | **Exploitation** (1) → **Pratique** (N) | `agriculture_durable` | mohamedaliselmi959 |
| Registre des récoltes | [`registre_recoltes/`](registre_recoltes/) | **Catégorie** (1) → **Récolte** (N) | `terraq` | *(à compléter)* |
| Location de matériel | [`location_materiel/`](location_materiel/) | **Produit** (1) → **Location** (N) | navigateur (`localStorage`) | *(à compléter)* |
| Catalogue | [`produit_et_categorie/`](produit_et_categorie/) | **Catégorie** (1) → **Produit** (N) | `terraq_catalogue` | rayen20007 |
| Boutique | [`vente_et_ecommerce/`](vente_et_ecommerce/) | **Commande / E-Commerce** (1) → **Vente** (N) | `terraq_market` | elaa46 (Ala Ben Salah) |
| Utilisateurs | [`gestion_utilisateurs/`](gestion_utilisateurs/) | **Rôle** (1) → **Utilisateur** (N), Rôle (N) ↔ Permission (N) | `terraq_utilisateurs` | *(à compléter)* |
| Blog | [`blog (article-type)/`](<blog (article-type)/>) | **Type** (1) → **Article** (N) | `terraq` | Narto7 |

Ce que chaque module doit avoir (mails des 16/11, 23/11 et 30/11) :
- **CRUD** des deux entités liées par une **jointure**, en **FrontOffice** et **BackOffice** ;
- **contrôle de saisie** en JavaScript **et** en PHP ;
- **règles métier** simples et une **fonctionnalité avancée** propre au module ;
- **sessions et sécurité** : `password_hash` / `password_verify`, rôles, jeton CSRF, requêtes préparées **PDO**, échappement des sorties ;
- architecture **MVC** en **POO**.

L'état de chaque module (ce qui est fait et ce qui manque) est dans [`docs/AUDIT_CONFORMITE.md`](docs/AUDIT_CONFORMITE.md).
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
├── index.php                  ← PORTAIL : page d'accueil qui relie les 8 modules
├── assets/
│   ├── terraq.php             ← éléments communs : terraqHead(), terraqBarre(), terraqLienPortail()
│   └── css/
│       ├── terraq-theme.css   ← DESIGN COMMUN (couleurs, polices, barre, portail)
│       └── modules/*.css      ← petite adaptation de chaque module au design commun
├── database/
│   └── terraq_integration.sql ← toutes les bases en UN SEUL import
├── docs/
│   ├── diagrammes/            ← diagrammes UML (cas d'utilisation, classes)
│   └── AUDIT_CONFORMITE.md    ← vérification de chaque module par rapport aux mails
├── gestion_agricole/          ← module Exploitations & Parcelles
├── agriculture_durable/       ← module Pratiques durables
├── registre_recoltes/         ← module Registre des récoltes
├── location_materiel/         ← module Location de matériel
├── produit_et_categorie/      ← module Catalogue
├── vente_et_ecommerce/        ← module Boutique
├── gestion_utilisateurs/      ← module Utilisateurs
└── blog (article-type)/       ← module Blog (serveur PHP séparé, port 3081)
```

### Comment l'intégration fonctionne
- Chaque module garde **son propre MVC** et sa propre base : on n'a pas réécrit le travail des membres.
- Chaque module charge le **même design** : `terraqHead('module')` dans son `<head>` ajoute les polices, `terraq-theme.css` et son fichier `css/modules/<module>.css`.
- Chaque FrontOffice affiche la **barre commune** (`terraqBarre('module')`) avec les liens vers tous les modules ; chaque BackOffice a un lien **« ← Portail TERRAQ »** dans son menu.
- Chaque module a son **propre cookie de session** (`session_name`), pour que les connexions ne se mélangent pas.
- La vérification de conformité de chaque module est dans [`docs/AUDIT_CONFORMITE.md`](docs/AUDIT_CONFORMITE.md).

### Diagrammes UML

Les diagrammes de **cas d'utilisation** et de **classes** sont dans [`docs/diagrammes/`](docs/diagrammes/) :

![Cas d'utilisation](docs/diagrammes/cas_utilisation.png)

![Diagramme de classes](docs/diagrammes/diagramme_classes.png)

## Contributors

| Membre (GitHub) | Module |
|-----------------|--------|
| rayenchihaoui7 | gestion_agricole |
| mohamedaliselmi959 | agriculture_durable |
| *(à compléter)* | registre_recoltes |
| *(à compléter)* | location_materiel |
| rayen20007 | produit_et_categorie |
| elaa46 (Ala Ben Salah) | vente_et_ecommerce · intégration |
| *(à compléter)* | gestion_utilisateurs |
| Narto7 | blog |

Les tâches sont suivies dans le **GitHub Project Board** : [TERRAQ – Project Board (PIWEB 2A8)](https://github.com/users/elaa46/projects/2) (Todo → In Progress → Done). Chaque tâche est une issue du dépôt.

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
PIWEB – Projet Technologies Web – 2A8 | 2026–2027

## Getting Started

1. Installer **XAMPP** et démarrer **Apache** et **MySQL**.
2. Mettre le dépôt dans `C:\xampp\htdocs\` (ou dans un sous-dossier, par exemple `htdocs\les taches\`) :
   ```bash
   git clone https://github.com/elaa46/Esprit-PIWEB-2A8-2027-Terraq.git
   ```
3. Ouvrir `http://localhost/phpmyadmin` → **Importer** → `database/terraq_integration.sql` (crée toutes les bases d'un coup).
4. Ouvrir le **portail** : `http://localhost/Esprit-PIWEB-2A8-2027-Terraq/` (ou `http://localhost/les%20taches/Esprit-PIWEB-2A8-2027-Terraq/`).
5. **Blog** : double-cliquer sur `blog (article-type)/Demarrer-TERRAQ-PHP.cmd`, garder la fenêtre ouverte, puis ouvrir `http://127.0.0.1:3081`.
   Si le dépôt n'est pas dans `htdocs\les taches\`, changer l'adresse du portail dans la barre de `blog (article-type)/View/blog.html` et `blog (article-type)/View/index.html`.
6. **Premier administrateur** :
   - Exploitations : `gestion_agricole/setup.php` (création du premier admin) ;
   - Récoltes : le premier compte inscrit (n° 10000) est administrateur (`registre_recoltes/.htaccess`) ;
   - Blog : `C:\xampp\php\php.exe "blog (article-type)/admin.php" --create admin@exemple.tn "Admin" "MotDePasse#2026"`.

Les autres comptes de démonstration (admin et user) sont indiqués dans le README de chaque module.

## Acknowledgments

Merci à nos enseignants et tuteurs du module Projet Technologies Web de **Esprit School of Engineering** pour les ateliers (Intégration de template, Sessions et Sécurité) et le suivi hebdomadaire.
