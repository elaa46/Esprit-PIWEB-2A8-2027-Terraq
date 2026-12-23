# TERRAQ – Module Gestion des utilisateurs

> Dépôt : `Esprit-PIWEB-2A8-2027-Terraq` — *Developed at Esprit School of Engineering – Tunisia · Academic Year 2026–2027 · PHP, MySQL, JavaScript*
>
> Topics : `esprit-school-of-engineering` `academic-project` `esprit-piweb` `2026-2027` `php` `mvc`

## Architecture MVC

| Couche | Dossier | Fichiers principaux |
|--------|---------|---------------------|
| **Modèle** | `models/utilisateurs/` | `Utilisateur.php`, `Role.php` |
| **Vue** | `views/FrontOffice/utilisateurs/` et `views/BackOffice/utilisateurs/` | FrontOffice : `inscription.php`, `connexion.php`, `profil.php`, `profil-modifier.php`, `mot-de-passe-oublie.php`, `reinitialiser.php` · BackOffice : `pages/` (utilisateurs, rôles, journal, tableau de bord) |
| **Contrôleur** | `controllers/FrontOffice/utilisateurs/` et `controllers/BackOffice/utilisateurs/` | `UtilisateurController.php`, `RoleController.php`, `AuthController.php`, `JournalController.php` · `UtilisateurAdminController.php`, `RoleAdminController.php`, `JournalAdminController.php`, `DashboardUtilisateursController.php` |

- Points d'entrée : `views/FrontOffice/utilisateurs/index.php` (FrontOffice) et `views/BackOffice/utilisateurs/index.php` · configuration : `config/utilisateurs.php` et `config/config.php` · sécurité : `config/Securite.php`
- **Entités liées par jointure** : **Rôle** (1) → **Utilisateur** (N), clé étrangère `utilisateur.idRole` → `role.idRole` (et Rôle ↔ Permission par `role_permission`)
- Base de données : `terraq_utilisateurs` (script `database/utilisateurs.sql`)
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

### FrontOffice (site public) — `views/FrontOffice/utilisateurs/`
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

### BackOffice (administration) — `views/BackOffice/utilisateurs/index.php?page=...`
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
| XSS : `htmlspecialchars` via la fonction `e()` | `config/utilisateurs.php` et `config/config.php`, toutes les vues |
| CSRF : jeton secret dans chaque formulaire POST | `config/Securite.php` (`champCsrf()`, `exigerCsrf()`) |
| Cookie de session `HttpOnly`, `SameSite=Strict`, mode strict | `config/terraq_compte.php` → `terraqDemarrerSession()` |
| Nouvel identifiant de session à la connexion (`session_regenerate_id`) | `AuthController::connecter()` |
| Déconnexion après 30 min d'inactivité | `AuthController::verifierSession()` |
| Détection de vol de session (empreinte du navigateur) | `Securite::empreinte()`, `verifierSession()` |
| Contrôle d'accès par rôle et permission | `AuthController::peut()`, `exigerPermission()`, `controllers/BackOffice/utilisateurs/ControllerUtilisateurs.php` |
| Journal de toutes les connexions (réussies et échouées) | `JournalController` |
| Lien « mot de passe oublié » : jeton aléatoire, stocké haché, 30 min, usage unique | `AuthController::demanderReinitialisation()` |
| Upload de photo : vrai type vérifié, 1 Mo max, nom aléatoire | `UtilisateurController::uploadAvatar()` |
| Redirection après connexion limitée au site (pas de redirection ouverte) | `connexion.php` |
| En-têtes `X-Frame-Options`, `X-Content-Type-Options`, `Content-Security-Policy` | `config/config.php` → `entetesSecurite()` |

### Contrôle de saisie
- **JavaScript** : chaque champ déclare ses règles (`data-rules="required|email|min:3"`), l'erreur s'affiche sous le champ.
- **PHP** : les mêmes règles dans `UtilisateurController::validerUtilisateur()` et `RoleController::validerRole()` (le JavaScript peut être désactivé).

## Tech Stack

### Frontend
- Le CSS est **séparé du code** : aucun `style="..."` ni `<style>` dans les pages, tout est dans `assets/utilisateurs/css/`
- Couleur de chaque rôle (choisie par l'administrateur) : `couleurs-roles.php` écrit une classe CSS par rôle (`.role-3 { --role: #A16207; }`)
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
config/utilisateurs.php            base terraq_utilisateurs, règles de sécurité, photos de profil
config/Securite.php                CSRF, IP, navigateur, empreinte de session
database/utilisateurs.sql
models/utilisateurs/                            Utilisateur, Role (attributs + getters/setters + fromArray)
controllers/FrontOffice/utilisateurs/           AuthController, UtilisateurController, RoleController, JournalController
controllers/BackOffice/utilisateurs/            ControllerUtilisateurs (base), SigninUtilisateurs, DashboardUtilisateurs, UtilisateurAdmin, RoleAdmin, JournalAdmin
views/FrontOffice/utilisateurs/
├── includes/                      init, head, spinner, navbar, footer, scripts, icons, helpers (avatar, badges)
└── index, inscription, connexion, profil, profil-modifier, mot-de-passe, mot-de-passe-oublie, reinitialiser...
views/BackOffice/utilisateurs/
├── index.php                      point d'entrée unique : ?page=...
├── routes.php, helpers.php        page => [Contrôleur, méthode] ; isActive(), url()
├── layout.php, partials/          head + sidebar (liens selon les permissions) + header + $content + footer + scripts
└── pages/                         dashboard, utilisateurs, utilisateur-voir, utilisateur-form, roles, role-form, journal
assets/utilisateurs/               css/, js/, img/ (avatars/ : photos envoyées, non versionnées)
```

## Contributors

| Membre | Partie | Branche Git |
|--------|--------|-------------|
| Module commun de l'équipe (compte unique et rôles pour toute la plateforme TERRAQ) | utilisateurs | branches `membre/<prenom-nom>` |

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
3. Ouvrez phpMyAdmin (http://localhost/phpmyadmin) → **Importer** → `database/utilisateurs.sql`.
4. Si votre MySQL a un mot de passe, modifiez-le dans `config/config.php` (méthode `config::getConnexion()`).
5. Ouvrez le site (l'adresse s'adapte toute seule au dossier, grâce à `terraqUrl()` dans `config/terraq.php`) :
   - FrontOffice : `http://localhost/<dossier>/views/FrontOffice/utilisateurs/`
   - BackOffice : `http://localhost/<dossier>/views/BackOffice/utilisateurs/index.php`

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
