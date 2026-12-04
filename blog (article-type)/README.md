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

## Intégration TERRAQ

- Le blog tourne maintenant **dans XAMPP** comme les autres modules : `.htaccess` envoie toutes les requêtes vers `router.php`, et les chemins des pages et du JavaScript sont relatifs (plus besoin du port 3081, qui reste possible avec `Demarrer-TERRAQ-PHP.cmd`).
- **Connexion commune** : le compte vient du module Utilisateurs ; le blog le relie à sa table `utilisateurs` par l'e-mail (`currentUser()` dans `Config/bootstrap.php`). La connexion, l'inscription, le mot de passe et la gestion des comptes se font dans le module Utilisateurs.
- Rôles : Administrateur → administrateur, Modérateur et Conseiller → conseiller, Agriculteur et Client → membre.

## Coaching Suivi 2
Voir `SUIVI-2.md` pour le CRUD de deux entités liées, le front/back-office, les règles métiers, les validations et la préparation GitHub Projects.
