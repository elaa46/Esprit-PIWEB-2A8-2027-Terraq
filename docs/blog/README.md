# Module Blog TERRAQ — FrontOffice / BackOffice en MVC (PHP + MySQL)

Le module a un **FrontOffice** (visiteurs et membres) et un **BackOffice** (administrateur), chacun en MVC :

```
models/blog/                        ← modèles du module (M)
controllers/FrontOffice/blog/       ← contrôleurs du site (C)
controllers/BackOffice/blog/        ← contrôleurs de l'administration (C)
views/FrontOffice/blog/        ← pages du site (V), entrée : index.php
views/BackOffice/blog/         ← pages d'administration (V), entrée : index.php
assets/blog/                ← css, js, images
config/blog.php             ← réglages du module (base : terraq)
```

**Fonctionnalités conservées :** authentification, mot de passe oublié, gestion des utilisateurs en CRUD et rôles administrateur, agriculteur, conseiller, espace agricole, assistant IA.

Installation : importer `database/blog/schema.sql` une seule fois, puis ouvrir le module depuis le portail. Pour l'assistant IA, une clé peut être mise dans `config/blog/config.ini` (dossier protégé par `.htaccess`) : **ne jamais pousser une clé sur GitHub**.

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `models/blog/` : `Article.php`, `TypeArticle.php`, `Blog.php`, `BlogSocial.php`, `UserBlog.php`, `Profile.php`, `Agriculture.php` | réutilise `models/blog/` |
| **Vue** | `views/FrontOffice/blog/` : `blog.php`, `espace.php`, `assistant.php`, `blog.js`, `blog-commun.js`, `blog-social.js`, `validation.js`, feuilles CSS | `views/BackOffice/blog/` : `articles.php`, `exploitations.php`, `includes/entete.php`, `blog-admin.js`, `agriculture-admin.js` |
| **Contrôleur** | `controllers/FrontOffice/blog/` : `BlogController.php`, `BlogSocialController.php`, `AuthBlogController.php`, `ProfileController.php` | `controllers/BackOffice/blog/` : `BlogAdminController.php`, `AgricultureController.php` |

- Points d'entrée : `views/FrontOffice/blog/index.php` (`?page=blog`, `espace`, `assistant`) et `views/BackOffice/blog/index.php` · API JSON : `index.php/api/...` · configuration : `config/blog.php` et `config/blog/` · scripts SQL : `database/blog/`
- **Entités liées par jointure** : **Type d'article** (1) → **Article** (N), clé étrangère `articles.type_id` → `types_articles.id`
- Base de données : `terraq` (scripts `database/blog/blog.sql`, `database/blog/schema.sql`)
- **Auteur** : Narto7 — preuves dans l'historique : `f2a79ab`, `2bcea5f`, `609d072` (30/11) et `1ce5193` (01/12, branche `fix/blog-crud-validation`) ; intégration dans TERRAQ : `1d37a19`.

## BackOffice : comment il fonctionne

- **Contrôle du rôle ADMIN** : les pages passent par `terraqExigerRole(['ADMIN'])` et les routes `/api/admin/…` par la permission `users.manage`. Un visiteur est envoyé à la connexion, un autre rôle reçoit une erreur 403.
- **Une seule logique métier** : le BackOffice utilise les modèles du FrontOffice et le même `BlogController::mutate()` pour écrire ; les règles et les validations sont donc identiques.
- **JavaScript partagé** : `blog-commun.js` contient les appels à l'API, le formulaire d'article et l'envoi des médias ; `blog.js` s'occupe du FrontOffice et `blog-admin.js` du BackOffice.

## Intégration TERRAQ

- Le blog tourne dans XAMPP comme les autres modules : pages PHP, et une API appelée par `index.php/api/...` (l'adresse après `index.php` est lue par `cheminApi()` dans `config/blog.php`).
- **Connexion commune** : le compte vient du module Utilisateurs ; le blog le relie à sa table `utilisateurs` par l'e-mail (`currentUser()` dans `config/blog/bootstrap.php`). La connexion, l'inscription, le mot de passe et la gestion des comptes se font dans le module Utilisateurs.
- Rôles : Administrateur → administrateur, Modérateur et Conseiller → conseiller, Agriculteur et Client → membre.

