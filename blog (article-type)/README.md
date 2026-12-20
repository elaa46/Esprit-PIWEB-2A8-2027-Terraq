# Module Blog TERRAQ — FrontOffice / BackOffice en MVC (PHP + MySQL)

Le module a un **FrontOffice** (visiteurs et membres) et un **BackOffice** (administrateur), chacun en MVC :

```text
blog (article-type)/
├── config.php             Démarrage : configuration, compte commun TERRAQ
├── config/                bootstrap.php, config.ini, Core/ (routeur, CSRF, rôles, validation)
├── database/              schema.sql, blog.sql, blog-exemples.sql, migrations
├── FrontOffice/
│   ├── index.php          Pages et routes des visiteurs et des membres
│   ├── controllers/       Blog, likes et commentaires, compte, profil, espace agricole, assistant
│   ├── models/            Article, TypeArticle, Blog, BlogSocial, User, Profile, Agriculture
│   └── views/             Pages HTML, CSS, JavaScript, media/ (images envoyées)
├── BackOffice/
│   ├── index.php          Pages et routes de l'administrateur (rôle ADMIN)
│   ├── controllers/       BlogAdminController, AgricultureController
│   └── views/             articles.php, exploitations.php, includes/, JavaScript
├── router.php             Porte d'entrée : sécurité, puis FrontOffice/ ou BackOffice/
├── admin.php              Création d'un administrateur en ligne de commande
└── Demarrer-TERRAQ-PHP.cmd
```

**Fonctionnalités conservées :** authentification, mot de passe oublié, gestion des utilisateurs en CRUD et rôles administrateur, agriculteur, conseiller, espace agricole, assistant IA.

Lire `config/INSTALLATION.md` pour installer sur XAMPP.

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `FrontOffice/models/` : `Article.php`, `TypeArticle.php`, `Blog.php`, `BlogSocial.php`, `User.php`, `Profile.php`, `Agriculture.php` | réutilise `FrontOffice/models/` |
| **Vue** | `FrontOffice/views/` : `blog.html`, `index.html`, `assistant.html`, `blog.js`, `blog-commun.js`, `blog-social.js`, `validation.js`, feuilles CSS | `BackOffice/views/` : `articles.php`, `exploitations.php`, `includes/entete.php`, `blog-admin.js`, `agriculture-admin.js` |
| **Contrôleur** | `FrontOffice/controllers/` : `BlogController.php`, `BlogSocialController.php`, `AuthController.php`, `ProfileController.php` | `BackOffice/controllers/` : `BlogAdminController.php`, `AgricultureController.php` |

- Point d'entrée : `router.php` (avec `.htaccess`), puis `FrontOffice/index.php` ou `BackOffice/index.php` · configuration : `config.php` et `config/` · scripts SQL : `database/`
- **Entités liées par jointure** : **Type d'article** (1) → **Article** (N), clé étrangère `articles.type_id` → `types_articles.id`
- Base de données : `terraq` (scripts `database/blog.sql`, `database/schema.sql`)
- **Auteur** : Narto7 — preuves dans l'historique : `f2a79ab`, `2bcea5f`, `609d072` (30/11) et `1ce5193` (01/12, branche `fix/blog-crud-validation`) ; intégration dans TERRAQ : `1d37a19`.

## BackOffice : comment il fonctionne

- **Contrôle du rôle ADMIN** : les pages passent par `terraqExigerRole(['ADMIN'])` et les routes `/api/admin/…` par la permission `users.manage`. Un visiteur est envoyé à la connexion, un autre rôle reçoit une erreur 403.
- **Une seule logique métier** : le BackOffice utilise les modèles du FrontOffice et le même `BlogController::mutate()` pour écrire ; les règles et les validations sont donc identiques.
- **JavaScript partagé** : `blog-commun.js` contient les appels à l'API, le formulaire d'article et l'envoi des médias ; `blog.js` s'occupe du FrontOffice et `blog-admin.js` du BackOffice.
- **Anciennes adresses** : `blog.html`, `index.html`, `api/…` et `media/…` à la racine redirigent vers le bon espace.

## Intégration TERRAQ

- Le blog tourne maintenant **dans XAMPP** comme les autres modules : `.htaccess` envoie toutes les requêtes vers `router.php`, et les chemins des pages et du JavaScript sont relatifs (plus besoin du port 3081, qui reste possible avec `Demarrer-TERRAQ-PHP.cmd`).
- **Connexion commune** : le compte vient du module Utilisateurs ; le blog le relie à sa table `utilisateurs` par l'e-mail (`currentUser()` dans `config/bootstrap.php`). La connexion, l'inscription, le mot de passe et la gestion des comptes se font dans le module Utilisateurs.
- Rôles : Administrateur → administrateur, Modérateur et Conseiller → conseiller, Agriculteur et Client → membre.

## Coaching Suivi 2
Voir `SUIVI-2.md` pour le CRUD de deux entités liées, le front/back-office, les règles métiers, les validations et la préparation GitHub Projects.
