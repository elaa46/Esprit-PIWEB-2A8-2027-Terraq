# TERRAQ — Architecture MVC (PHP + MySQL)

Le code du projet est rangé sous les **4 dossiers demandés** :

```text
TERRAQ/
├── Model/                 Modèles et requêtes MySQL
│   ├── User.php
│   └── Profile.php
├── View/                  Interfaces HTML, CSS, JavaScript
│   ├── index.html
│   ├── assistant.html
│   ├── portal.js
│   ├── users.js
│   └── ...
├── Controller/            Logique métier et contrôleurs PHP
│   ├── AuthController.php
│   ├── UserController.php
│   ├── ProfileController.php
│   ├── assistant.php
│   ├── oauth.php
│   └── workspace.php
├── Config/                Configuration MySQL, sécurité et SQL
│   ├── bootstrap.php
│   ├── config.example.ini
│   ├── schema.sql
│   ├── INSTALLATION.md
│   └── Core/
├── router.php             Point d'entrée des routes API
├── bootstrap.php          Charge Config/bootstrap.php
├── admin.php              Création du compte administrateur
└── Demarrer-TERRAQ-PHP.cmd
```

Les points d'entrée PHP à la racine sont indispensables au démarrage de l'application ; tous les modules sont dans les quatre dossiers MVC demandés.

**Fonctionnalités conservées :** authentification, mot de passe oublié, gestion des utilisateurs en CRUD et rôles administrateur, agriculteur, conseiller, espace agricole, assistant IA.

Lire `Config/INSTALLATION.md` pour installer sur XAMPP.

## Architecture MVC

| Couche | Dossier | Fichiers principaux |
|--------|---------|---------------------|
| **Modèle** | `Model/` | `Article.php`, `TypeArticle.php`, `Blog.php`, `BlogSocial.php`, `User.php`, `Profile.php`, `Agriculture.php` |
| **Vue** | `View/` | `blog.html`, `index.html`, `assistant.html`, `blog.js`, `blog-social.js`, `validation.js`, `blog.css`, `style.css` |
| **Contrôleur** | `Controller/` | `BlogController.php`, `BlogSocialController.php`, `AuthController.php`, `UserController.php`, `ProfileController.php`, `AgricultureController.php` |

- Points d'entrée : `router.php`, `bootstrap.php`, `admin.php` · configuration et scripts SQL : `Config/`
- **Entités liées par jointure** : **Type d'article** (1) → **Article** (N), clé étrangère `articles.type_id` → `types_articles.id`
- Base de données : `terraq` (scripts `Config/blog.sql`, `Config/schema.sql`)
- **Auteur** : Narto7 — preuves dans l'historique : `f2a79ab`, `2bcea5f`, `609d072` (30/11) et `1ce5193` (01/12, branche `fix/blog-crud-validation`) ; intégration dans TERRAQ : `1d37a19`.

## Intégration TERRAQ

- Le blog tourne maintenant **dans XAMPP** comme les autres modules : `.htaccess` envoie toutes les requêtes vers `router.php`, et les chemins des pages et du JavaScript sont relatifs (plus besoin du port 3081, qui reste possible avec `Demarrer-TERRAQ-PHP.cmd`).
- **Connexion commune** : le compte vient du module Utilisateurs ; le blog le relie à sa table `utilisateurs` par l'e-mail (`currentUser()` dans `Config/bootstrap.php`). La connexion, l'inscription, le mot de passe et la gestion des comptes se font dans le module Utilisateurs.
- Rôles : Administrateur → administrateur, Modérateur et Conseiller → conseiller, Agriculteur et Client → membre.

## Coaching Suivi 2
Voir `SUIVI-2.md` pour le CRUD de deux entités liées, le front/back-office, les règles métiers, les validations et la préparation GitHub Projects.
