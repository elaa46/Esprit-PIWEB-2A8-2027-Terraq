# TERRAQ – Module Gestion des utilisateurs

> Dépôt : `Esprit-PIWEB-2A8-2027-Terraq` — *Developed at Esprit School of Engineering – Tunisia · Academic Year 2026–2027 · PHP, MySQL, JavaScript*
>
> Topics : `esprit-school-of-engineering` `academic-project` `esprit-piweb` `2026-2027` `php` `mvc`

## Architecture MVC

| Couche | Dossier | Fichiers principaux |
|--------|---------|---------------------|
| **Modèle** | `FrontOffice/models/` | `Utilisateur.php`, `Role.php` |
| **Vue** | `FrontOffice/views/` et `BackOffice/views/` | FrontOffice : `inscription.php`, `connexion.php`, `profil.php`, `profil-modifier.php`, `mot-de-passe-oublie.php`, `reinitialiser.php` · BackOffice : `pages/` (utilisateurs, rôles, journal, tableau de bord) |
| **Contrôleur** | `FrontOffice/controllers/` et `BackOffice/controllers/` | `UtilisateurController.php`, `RoleController.php`, `AuthController.php`, `JournalController.php` · `UtilisateurAdminController.php`, `RoleAdminController.php`, `JournalAdminController.php`, `DashboardController.php` |

- Points d'entrée : `index.php` (FrontOffice) et `BackOffice/index.php` · configuration : `config.php` · sécurité : `Securite.php`
- **Entités liées par jointure** : **Rôle** (1) → **Utilisateur** (N), clé étrangère `utilisateur.idRole` → `role.idRole` (et Rôle ↔ Permission par `role_permission`)
- Base de données : `terraq_utilisateurs` (script `database/terraq_utilisateurs.sql`)
- **Auteur** : Module commun de l'équipe (compte unique et rôles pour toute la plateforme TERRAQ) — dans l'historique, le module arrive avec le commit initial `7e2ef83` (Ala Ben Salah, 29/11) ; la répartition des parties est dans [`EQUIPE.md`](EQUIPE.md).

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

Ce module de la plateforme TERRAQ gère **les comptes, les rôles, les permissions, la sécurité et les sessions**. Entités liées par jointure : **Rôle** (1) → **Utilisateur** (N), et **Rôle** (N) ↔ **Permission** (N).

```
role (1) ────< (N) utilisateur          utilisateur.idRole → role.idRole
role (N) >──< (N) permission            via la table role_permission
utilisateur (1) ────< (N) journal_connexion
```

## Features

### FrontOffice (site public) — `FrontOffice/views/`
| Page | Rôle |
|------|------|
| `index.php` | Accueil : présentation des rôles (Agriculteur, Client, Conseiller) et de leurs accès |
| `inscription.php` | Créer un compte Agriculteur ou Client (jauge de force du mot de passe) |
| `connexion.php` / `deconnexion.php` | Se connecter / se déconnecter |
| `mot-de-passe-oublie.php` → `reinitialiser.php` | Lien de réinitialisation valable 30 min, utilisable une seule fois |
| `profil.php` | « Mon espace » : infos, complétion du profil, **mes accès** (permissions du rôle), dernières connexions |
| `profil-modifier.php` | Modifier ses informations et sa photo |
| `mot-de-passe.php` | Changer son mot de passe (l'ancien est demandé) |
| `403.php`, `404.php` | Accès refusé / page introuvable |

### BackOffice (administration) — `BackOffice/index.php?page=...`
| Page | Permission demandée |
|------|---------------------|
| `dashboard` : chiffres clés, inscriptions 7 jours, utilisateurs par rôle, comptes à valider | `dashboard.voir` |
| `utilisateurs`, `utilisateur-voir` : liste (recherche, filtres rôle/statut, tri) et fiche | `utilisateurs.voir` |
| `utilisateur-ajouter`, `utilisateur-modifier`, `utilisateur-statut`, `utilisateur-supprimer` | `utilisateurs.gerer` |
| `roles`, `role-ajouter`, `role-modifier`, `role-supprimer` + matrice « Qui peut faire quoi ? » | `roles.gerer` |
| `journal` : toutes les tentatives de connexion | `journal.voir` |

### Règles métier

**Simples**
- E-mail unique ; nom et prénom en lettres ; téléphone tunisien à 8 chiffres ; ville dans la liste.
- Mot de passe fort : 8 caractères, une majuscule, une minuscule, un chiffre.
- Code et nom de rôle uniques ; au moins une permission par rôle.

**Avancées**
- Un compte **Agriculteur** est créé « en attente » : un modérateur doit le valider avant la première connexion.
- **Verrouillage** du compte 15 minutes après 5 mots de passe faux (protection force brute).
- Il reste **toujours au moins un administrateur actif** (impossible de le supprimer, le bloquer ou lui retirer son rôle).
- On ne peut **ni supprimer, ni bloquer, ni changer le rôle de son propre compte**.
- Un **modérateur** ne peut pas modifier un administrateur ni donner un rôle d'administration.
- Un **rôle de base** ne peut pas être supprimé ; un rôle encore utilisé non plus.
- Un rôle avec accès à l'administration doit avoir la permission « Voir le tableau de bord ».
- Bloquer un utilisateur le **déconnecte immédiatement** (la session est revérifiée à chaque page).

### Sécurité et sessions (atelier « Sessions et Sécurité »)

| Protection | Où dans le code |
|-----------|-----------------|
| Mots de passe chiffrés (`password_hash` / `password_verify`) | `UtilisateurController::ajouter()`, `AuthController::connecter()` |
| Injection SQL : requêtes préparées PDO (vraies, `EMULATE_PREPARES = false`) | tous les contrôleurs |
| XSS : `htmlspecialchars` via la fonction `e()` | `config.php`, toutes les vues |
| CSRF : jeton secret dans chaque formulaire POST | `Securite.php` (`champCsrf()`, `exigerCsrf()`) |
| Cookie de session `HttpOnly`, `SameSite=Strict`, mode strict | `config.php` → `demarrerSession()` |
| Nouvel identifiant de session à la connexion (`session_regenerate_id`) | `AuthController::connecter()` |
| Déconnexion après 30 min d'inactivité | `AuthController::verifierSession()` |
| Détection de vol de session (empreinte du navigateur) | `Securite::empreinte()`, `verifierSession()` |
| Contrôle d'accès par rôle et permission | `AuthController::peut()`, `exigerPermission()`, `BackOffice/controllers/Controller.php` |
| Journal de toutes les connexions (réussies et échouées) | `JournalController` |
| Lien « mot de passe oublié » : jeton aléatoire, stocké haché, 30 min, usage unique | `AuthController::demanderReinitialisation()` |
| Upload de photo : vrai type vérifié, 1 Mo max, nom aléatoire | `UtilisateurController::uploadAvatar()` |
| Redirection après connexion limitée au site (pas de redirection ouverte) | `connexion.php` |
| En-têtes `X-Frame-Options`, `X-Content-Type-Options`, `Content-Security-Policy` | `config.php` → `entetesSecurite()` |

### Contrôle de saisie
- **JavaScript** : chaque champ déclare ses règles (`data-rules="required|email|min:3"`), l'erreur s'affiche sous le champ.
- **PHP** : les mêmes règles dans `UtilisateurController::validerUtilisateur()` et `RoleController::validerRole()` (le JavaScript peut être désactivé).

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
gestion_utilisateurs/
├── config.php                    connexion PDO + session sécurisée + fonctions utiles
├── Securite.php                  CSRF, IP, navigateur, empreinte de session
├── database/terraq_utilisateurs.sql
├── FrontOffice/
│   ├── models/                   Utilisateur.php, Role.php  (attributs + getters/setters + fromArray)
│   ├── controllers/              UtilisateurController, RoleController, JournalController (SQL + contrôle de saisie)
│   │                             AuthController (inscription, connexion, session, accès)
│   └── views/
│       ├── includes/             init, head, spinner, navbar ($currentPage + navActive), footer, scripts,
│       │                         icons, helpers (avatar, badges)
│       ├── assets/               css/style.css, js/validation.js, js/main.js, img/
│       └── index, inscription, connexion, deconnexion, mot-de-passe-oublie, reinitialiser,
│           profil, profil-modifier, mot-de-passe, 403, 404
└── BackOffice/
    ├── index.php                 point d'entrée unique : ?page=...
    ├── routes.php                page => [Contrôleur, méthode]
    ├── helpers.php               isActive(), url()
    ├── controllers/              Controller (render + contrôle d'accès), SigninController, DashboardController,
    │                             UtilisateurAdminController, RoleAdminController, JournalAdminController
    └── views/
        ├── layout.php            head + sidebar + header + $content + footer + scripts
        ├── partials/             head (+ preloader), sidebar (liens selon les permissions), header, footer, scripts
        ├── pages/                dashboard, utilisateurs, utilisateur-voir, utilisateur-form,
        │                         roles, role-form, journal, signin, 403
        └── assets/               css/admin-style.css, js/admin.js
```

## Contributors

| Membre | Partie | Branche Git |
|--------|--------|-------------|
| Module commun de l'équipe (compte unique et rôles pour toute la plateforme TERRAQ) | gestion_utilisateurs | branches `membre/<prenom-nom>` |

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
3. Ouvrez phpMyAdmin (http://localhost/phpmyadmin) → **Importer** → `database/terraq_utilisateurs.sql`.
4. Si votre MySQL a un mot de passe, modifiez-le dans `config.php` (méthode `config::getConnexion()`).
5. Ouvrez le site (l'adresse s'adapte toute seule au dossier, grâce à `calculerBaseUrl()` dans `config.php`) :
   - FrontOffice : `http://localhost/<dossier>/gestion_utilisateurs/`
   - BackOffice : `http://localhost/<dossier>/gestion_utilisateurs/BackOffice/index.php`

### Comptes de démonstration

| Compte de démo | E-mail | Mot de passe |
|----------------|--------|--------------|
| Administrateur | admin@terraq.tn | Terraq@2026 |
| Modérateur | moderateur@terraq.tn | Terraq@2026 |
| Agriculteur | salma@terraq.tn | Terraq@2026 |
| Client | mariem@mail.tn | Terraq@2026 |
| Agriculteur en attente | youssef@terraq.tn | Terraq@2026 (refusé tant qu'il n'est pas validé) |
| Client bloqué | sami@mail.tn | Terraq@2026 (refusé) |

Pour remettre les données à zéro : réimportez le fichier SQL.

Répartition du travail en équipe : voir **[EQUIPE.md](EQUIPE.md)**.

## Acknowledgments

- Ateliers « Intégration Template » et « Sessions et Sécurité » du module Projet Technologies Web 2A – Esprit School of Engineering.
- Photos : [Unsplash](https://unsplash.com) (licence libre).
