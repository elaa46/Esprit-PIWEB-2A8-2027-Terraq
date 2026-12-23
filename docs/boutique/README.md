# TERRAQ Market – Module Vente & E-Commerce

> Dépôt : `Esprit-PIWEB-2A8-2027-Terraq` — *Developed at Esprit School of Engineering – Tunisia · Academic Year 2026–2027 · PHP, MySQL, JavaScript*
>
> Topics : `esprit-school-of-engineering` `academic-project` `esprit-piweb` `2026-2027` `php` `mvc`

## Architecture MVC

| Couche | Dossier | Fichiers principaux |
|--------|---------|---------------------|
| **Modèle** | `FrontOffice/models/` | `ECommerce.php` (commande), `Vente.php`, `Produit.php`, `UserModel.php` |
| **Vue** | `FrontOffice/views/` et `BackOffice/views/` | FrontOffice : `boutique.php`, `produit.php`, `panier.php`, `commande.php`, `confirmation.php`, `ecommerce.php` (mes commandes), `modifier-commande.php` · BackOffice : `pages/commandes.php`, `pages/commande-form.php`, `pages/ventes.php`, `pages/vente-form.php`, `pages/dashboard.php` |
| **Contrôleur** | `FrontOffice/controllers/` et `BackOffice/controllers/` | `ECommerceController.php`, `VenteController.php`, `ProduitController.php`, `VendeurController.php`, `AuthController.php` · `CommandeAdminController.php`, `VenteAdminController.php`, `ProduitAdminController.php`, `DashboardController.php` |

- Points d'entrée : `index.php` (FrontOffice) et `BackOffice/index.php` · configuration : `config.php`
- **Entités liées par jointure** : **Commande** (1) → **Vente** (N), clé étrangère `vente.idCommande` → `commande.idCommande`
- Base de données : `terraq_market` (script `database/terraq_market.sql`)
- **Auteur** : Ala Ben Salah (`elaa46`) — preuves dans l'historique : `7e2ef83` (commit initial, 29/11), `342dc16`, `3067d89`, `41a105b` (03/12), puis les commits `feat(vente)` de la semaine 51.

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

Ce module de la plateforme TERRAQ gère la **boutique en ligne** : deux entités liées par une jointure, **E-Commerce** (la commande, 1) → **Vente** (une ligne par produit vendu, N). Les clients achètent depuis le FrontOffice, l'administrateur gère commandes et ventes depuis le BackOffice.

## Features

**FrontOffice** (`FrontOffice/views/`)
- `home.php` : accueil ; `boutique.php` : offres (recherche, tri, bio) ; `produit.php` : fiche produit
- `panier.php` : panier en session (ajout en AJAX, quantités) ; `commande.php` → `confirmation.php`
- `ecommerce.php` : *Mes commandes* (frise de statut, annulation, modification) ; `modifier-commande.php` : le client modifie la livraison et le paiement d'une commande **En attente** ; `meilleures-ventes.php` : podium et top 10
- `inscription.php`, `connexion.php`, `mon-espace.php` (commandes du compte), `deconnexion.php`, `403.php`

**BackOffice** (`BackOffice/index.php?page=...`, réservé au rôle `admin`)
- `dashboard` : chiffre d'affaires, graphique 7 jours, ventes par catégorie, top produits
- CRUD **commandes** : `commandes`, `commande-voir` (détail + ventes = jointure), `commande-ajouter`, `commande-modifier`, `commande-statut`, `commande-supprimer`
- CRUD **ventes** : `ventes`, `vente-ajouter`, `vente-modifier`, `vente-statut`, `vente-supprimer`
- `produits` : modération des offres (publier / masquer / supprimer)

### Règles métier

**Simples** : coordonnées du client valides (nom en lettres, e-mail, téléphone à 8 chiffres, ville de la liste) ; quantité entière ≥ 1 ; statut dans la liste.

**Avancées**
- **Stock** : une vente ne peut pas dépasser le stock ; le stock baisse à la commande et revient quand une vente / commande est annulée ou supprimée.
- **Totaux recalculés** automatiquement à chaque ajout, modification ou suppression de vente ; **livraison gratuite dès 100 DT** (sinon 7 DT).
- Le statut d'une commande se propage à ses ventes (confirmée, livrée, annulée) ; une commande **annulée est figée**.
- Le client peut **modifier** sa livraison et son paiement tant que la commande est « En attente » (pas l'e-mail ni les montants), et l'**annuler** tant qu'elle n'est pas expédiée ; commande passée dans une **transaction** (tout ou rien).
- Classement des **meilleures ventes** et des meilleurs vendeurs (GROUP BY).

### Fonctionnalité avancée : export Excel des ventes
- Dans l'admin, page **Ventes**, le bouton **« Exporter (Excel) »** télécharge un fichier `ventes-AAAA-MM-JJ.csv` qui s'ouvre dans Excel.
- Le fichier contient **les ventes affichées** : il respecte les filtres (statut, ferme).
- Code : `VenteAdminController::exporter()` (environ 20 lignes, avec `fputcsv()` de PHP) + la route `ventes-export`.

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
vente_et_ecommerce/
├── config.php                     PDO (Singleton) + session sécurisée + en-têtes + règles de livraison
├── database/terraq_market.sql     tables vendeur, produit, commande, vente, users + données de démo
├── FrontOffice/
│   ├── models/                    ECommerce, Vente, Produit, UserModel (attributs + getters/setters + fromArray)
│   ├── controllers/               ECommerceController, VenteController, ProduitController, VendeurController, AuthController
│   └── views/
│       ├── includes/              head, navbar (panier + session), footer, scripts, icons, carte-produit
│       ├── assets/                css/style.css, js/ (main.js, validation.js), img/
│       └── home, boutique, produit, panier, commande, confirmation, ecommerce, meilleures-ventes,
│           inscription, connexion, mon-espace, deconnexion, 403
└── BackOffice/
    ├── index.php                  point d'entrée unique : ?page=...
    ├── routes.php                 page => [Contrôleur, méthode]
    ├── helpers.php                isActive(), url(), erreurChamp()
    ├── controllers/               Controller, Signin, Dashboard, VenteAdmin, CommandeAdmin, ProduitAdmin
    └── views/
        ├── layout.php             head + sidebar + header + $content + footer + scripts
        ├── partials/              head (+ preloader), sidebar, header, footer, scripts
        ├── pages/                 dashboard, ventes, vente-form, commandes, commande-voir, commande-form, produits, signin
        └── assets/                css/admin-style.css, js/admin.js
```

## Contributors

| Membre | Partie | Branche Git |
|--------|--------|-------------|
| Ala Ben Salah (`elaa46`) | vente_et_ecommerce | `membre/ala-ben-salah` |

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
3. Ouvrez phpMyAdmin (http://localhost/phpmyadmin) → **Importer** → `database/terraq_market.sql`.
4. Si votre MySQL a un mot de passe, modifiez-le dans `config.php` (méthode `config::getConnexion()`).
5. Ouvrez le site (l'adresse s'adapte toute seule au dossier, grâce à `calculerBaseUrl()` dans `config.php`) :
   - FrontOffice : `http://localhost/<dossier>/vente_et_ecommerce/`
   - BackOffice : `http://localhost/<dossier>/vente_et_ecommerce/BackOffice/index.php`

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Administrateur (BackOffice) | admin@terraq.tn | Admin@2026 |
| Client (FrontOffice) | karim@mail.tn | User@2026 |

Pour remettre les données à zéro : réimportez le fichier SQL.

## Acknowledgments

- Ateliers « Intégration Template » et « Sessions et Sécurité » du module Projet Technologies Web 2A – Esprit School of Engineering.
- Photos : [Unsplash](https://unsplash.com) (licence libre).
