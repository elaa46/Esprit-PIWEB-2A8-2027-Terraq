# Blog TERRAQ — Suivi 2 (coaching du 30/11)

## 1. CRUD de deux entités liées par une jointure

| Type d'article (`types_articles`) | Article (`articles`) |
|---|---|
| id, nom, description | id, **type_id (clé étrangère)**, utilisateur_id, titre, contenu, image_url, video_url, publie, cree_le, modifie_le |

- Relation **1 type → N articles** (`ON DELETE RESTRICT`).
- Jointure : `Blog::articles()` fait `articles INNER JOIN types_articles` (nom du type) et `LEFT JOIN utilisateurs` (nom de l'auteur).
- Classes **POO** avec attributs privés et getters/setters : `FrontOffice/models/Article.php`, `FrontOffice/models/TypeArticle.php` (utilisées par `FrontOffice/models/Blog.php` pour l'ajout et la modification).

## 2. FrontOffice et BackOffice

| Espace | Qui ? | Fonctions |
|---|---|---|
| FrontOffice `FrontOffice/blog.html` | tout le monde | lecture des articles publiés, recherche par titre ou auteur, filtre par type, « Voir plus » (300 caractères) |
| | membre connecté | écrire, modifier et supprimer **ses** articles, brouillon/publié, image et vidéo, likes et commentaires |
| BackOffice `BackOffice/index.php` | rôle **Administrateur** | CRUD de **tous** les articles et des **types** |

Intégration : le compte vient du module **Utilisateurs** (connexion commune à tout TERRAQ). Le blog relie ce compte à sa table `utilisateurs` par l'e-mail pour garder les auteurs des articles.

## 3. Règles métier

- **Simples** : titre de 5 à 160 caractères ; texte de 20 à 20 000 caractères ; type obligatoire et existant ; nom de type de 2 à 80 caractères ; un membre ne modifie/supprime que ses articles ; un type qui contient des articles ne peut pas être supprimé ; un brouillon n'apparaît pas dans le flux public.
- **Avancées** : médias contrôlés (type MIME réel, 5 Mo pour les images, 25 Mo pour les vidéos, noms aléatoires) ; **likes** (un seul par membre et par article) ; **commentaires** (2 à 1000 caractères, suppression par l'auteur ou l'administrateur) ; aperçu limité à 300 caractères.

## 4. Contrôle de saisie

- **JavaScript** : `FrontOffice/views/validation.js` et les contrôles des formulaires dans `FrontOffice/views/blog-commun.js`.
- **PHP** : `FrontOffice/models/Blog.php` (`articleSave`, `typeSave`, `media`) et `config/Core/Validator.php`.

## 5. Sécurité

Session commune TERRAQ, jeton **CSRF** (en-tête `X-CSRF-Token`) sur chaque écriture, contrôle de l'origine de la requête, requêtes préparées **PDO**, en-têtes de sécurité (CSP, X-Frame-Options…), `config.ini` jamais servi (`.htaccess`).

## 6. Lancer le blog

- **Dans XAMPP** (intégration) : `http://localhost/…/Esprit-PIWEB-2A8-2027-Terraq/blog%20(article-type)/` — le fichier `.htaccess` envoie toutes les requêtes vers `router.php`.
- **Seul** : `Demarrer-TERRAQ-PHP.cmd` puis `http://127.0.0.1:3081`.
