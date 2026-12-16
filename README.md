# TERRAQ – Plateforme agricole (marché paysan en ligne)

> **Esprit-PIWEB-2A8-2027-Terraq** · Developed at **Esprit School of Engineering – Tunisia** · Academic Year 2026–2027 · PHP 8, MySQL, PDO, MVC, JavaScript

## Overview

This project was developed as part of the **PIWEB – Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

TERRAQ relie les agriculteurs tunisiens et les clients : gestion des exploitations et des parcelles, pratiques durables, registre des récoltes, location de matériel, catalogue de produits, boutique en ligne, gestion des comptes et blog communautaire. Les **8 modules** de l'équipe sont **intégrés** dans ce dépôt : un **portail commun** (`index.php`), **un seul compte pour tous les modules** (module Utilisateurs, une seule session), des **rôles** qui décident qui ouvre chaque BackOffice, une **barre de navigation commune** et un **design commun**.

## Features

| Module | Dossier | Entités liées par jointure | Base de données | Réalisé par |
|--------|---------|----------------------------|-----------------|-------------|
| Gestion des exploitations | [`gestion_agricole/`](gestion_agricole/) | **Exploitation** (1) → **Parcelle** (N) | `gestion_agricole` | rayenchihaoui7 |
| Pratiques durables | [`agriculture_durable/`](agriculture_durable/) | **Exploitation** (1) → **Pratique** (N) | `agriculture_durable` | mohamedaliselmi959 |
| Registre des récoltes | [`registre_recoltes/`](registre_recoltes/) | **Catégorie** (1) → **Récolte** (N) | `terraq_recoltes` | *(à compléter)* |
| Location de matériel | [`location_materiel/`](location_materiel/) | **Matériel** (1) → **Location** (N) | `terraq_location` | *(à compléter)* |
| Catalogue | [`produit_et_categorie/`](produit_et_categorie/) | **Catégorie** (1) → **Produit** (N) | `terraq_catalogue` | rayen20007 |
| Boutique | [`vente_et_ecommerce/`](vente_et_ecommerce/) | **Commande / E-Commerce** (1) → **Vente** (N) | `terraq_market` | elaa46 (Ala Ben Salah) |
| Utilisateurs (**comptes communs**) | [`gestion_utilisateurs/`](gestion_utilisateurs/) | **Rôle** (1) → **Utilisateur** (N), Rôle (N) ↔ Permission (N) | `terraq_utilisateurs` | *(à compléter)* |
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
│   ├── terraq_compte.php      ← COMPTE COMMUN : session TERRAQ, terraqCompte(), terraqExigerRole()
│   ├── deconnexion.php, 403.php ← déconnexion commune, page « accès refusé »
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
└── blog (article-type)/       ← module Blog (dans XAMPP grâce à .htaccess)
```

### Comment l'intégration fonctionne
- Chaque module garde **son propre MVC** et sa propre base.
- **Un seul compte** : les comptes et les rôles sont ceux du module Utilisateurs (`terraq_utilisateurs`). Tous les modules partagent **une seule session PHP** (`TERRAQ`) grâce à `assets/terraq_compte.php` : on se connecte une fois, on est connecté partout ; on se déconnecte une fois, on est déconnecté partout.
- **Plus de comptes en double** : Pratiques durables et Récoltes n'ont plus de table d'utilisateurs ; Exploitations, Catalogue, Boutique et Blog **relient** le compte commun à leur table par l'e-mail (pour garder leurs clés étrangères : propriétaire d'une exploitation, auteur d'un article…). Leur page de connexion renvoie vers la connexion commune.
- **Rôles partout** (`terraqExigerRole()`, vérifié à chaque page) :

| Module | FrontOffice | BackOffice |
|---|---|---|
| Exploitations | Agriculteur | Administrateur |
| Pratiques durables | Agriculteur, Conseiller | Administrateur |
| Registre des récoltes | Agriculteur | Administrateur |
| Location de matériel | catalogue public ; louer : Agriculteur, Client | Administrateur |
| Catalogue, Boutique | public (compte pour commander / favoris) | Administrateur |
| Utilisateurs | inscription, connexion, profil | Administrateur, Modérateur |
| Blog | lecture publique ; écrire : membres connectés | Administrateur |

- **Design commun** : `terraqHead('module')` ajoute les polices, `terraq-theme.css` et `css/modules/<module>.css` ; `terraqBarre('module')` affiche la barre commune (modules + compte connecté) ; chaque BackOffice a un lien « ← Portail TERRAQ ».
- Les sites **séparés** (sans intégration) restent dans `htdocs\les taches\produit_et_categorie`, `vente_et_ecommerce` et `gestion_utilisateurs`.
- La vérification de chaque module par rapport aux mails est dans [`docs/AUDIT_CONFORMITE.md`](docs/AUDIT_CONFORMITE.md).

### Liaison entre modules : Catalogue ↔ Boutique
Les modules **Produit et Catégorie** et **Vente et E-commerce** sont reliés **sans être fusionnés** : chacun garde son CRUD, son MVC, sa classe `config` et sa base. Ils ne s'incluent jamais (deux classes `config` = erreur « Cannot declare class config ») : ils communiquent seulement par **un lien** et par **une petite API JSON**.

```
 Module Produit et Catégorie (terraq_catalogue)            Module Vente et E-commerce (terraq_market)
 ┌─────────────────────────────────────────────┐          ┌─────────────────────────────────────────────┐
 │ FrontOffice/views/produit.php (fiche)       │  lien    │ FrontOffice/views/boutique.php?q=<nom>      │
 │ + cartes de la liste  [Acheter] ────────────┼─────────►│ (la recherche existante de la boutique)     │
 │                                             │          │                                             │
 │ api.php  (GET, JSON, lecture seule)         │  fetch   │ FrontOffice/views/produit.php (fiche)       │
 │  ?action=produit&nom=...  ◄─────────────────┼──────────┤ + assets/js/infos-catalogue.js             │
 │  ?action=categories                         │  JSON    │   → encadré « Infos du catalogue »          │
 │  └─ ProduitController::chercherParNom()     ├─────────►│     (caché si l'API ne répond pas)          │
 └─────────────────────────────────────────────┘          └─────────────────────────────────────────────┘
```

- **Lien Catalogue → Boutique** : `lienBoutique($nom)` (dans `produit_et_categorie/config.php`) construit l'adresse avec `terraqUrl()`, donc elle marche quel que soit le dossier dans `htdocs`.
- **API** `produit_et_categorie/api.php` :
  - `?action=produit&nom=Poires` → `{ categorie, couleur, origine, bio, moisDebut, moisFin, deSaison, fiche }`, ou `null` si le produit n'est pas (ou plus) visible dans le catalogue ;
  - `?action=categories` → `[{ id, nom, couleur, nbProduits }]` ;
  - erreurs : `400` (action inconnue, `nom` manquant ou trop long), `405` (autre méthode que GET), `500` (sans détail technique). Requête préparée PDO ; ni prix, ni stock, ni produit caché ne sont exposés.
- **Boutique → API** : `infos-catalogue.js` (fichier `.js` : la CSP interdit le JavaScript inline) lit l'adresse de l'API dans `data-api`, appelle l'API (4 s maximum) et remplit l'encadré avec `textContent`. Si l'API renvoie `null`, une erreur ou ne répond pas, l'encadré reste caché : **chaque module marche toujours seul**.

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
5. Cliquer sur **Connexion** (en haut) avec un compte de démonstration — mot de passe `Terraq@2026` pour tous :

| Rôle | E-mail |
|---|---|
| Administrateur (tous les BackOffices) | `admin@terraq.tn` |
| Modérateur | `moderateur@terraq.tn` |
| Agriculteur | `salma@terraq.tn`, `ahmed@terraq.tn` |
| Client | `mariem@mail.tn` |
| Conseiller agricole | `bacem@terraq.tn` |

## Acknowledgments

Merci à nos enseignants et tuteurs du module Projet Technologies Web de **Esprit School of Engineering** pour les ateliers (Intégration de template, Sessions et Sécurité) et le suivi hebdomadaire.
