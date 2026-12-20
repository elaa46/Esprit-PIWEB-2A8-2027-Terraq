# TERRAQ Blog · Articles agricoles, images et vidéos

## Fonctionnalités
- Front Office public : articles publiés, filtre par type et recherche par nom d'article ou nom d'auteur.
- Un **agriculteur connecté** peut créer un article : titre, type, texte, image (JPEG/PNG/WebP), vidéo (MP4/WebM), statut publié/brouillon.
- Un agriculteur peut modifier ou supprimer uniquement ses propres articles.
- L'administrateur peut modifier et supprimer tous les articles, ainsi qu'ajouter/modifier/supprimer les types.
- Toute écriture est protégée par session et jeton CSRF. Uploads contrôlés par MIME et taille (images 5 Mo, vidéos 25 Mo), noms aléatoires.

## Base MySQL / XAMPP
- Première installation : importer **database/schema.sql** (les tables et colonnes Blog sont déjà incluses).
- Si vous avez **déjà installé l'ancien Blog**, importer **database/blog-migration.sql UNE SEULE FOIS**.
- Pour installer le blog sur une base Terraq ancienne sans tables Blog, importer **database/blog.sql**.
- Les articles créés avant cette version n'ont pas d'auteur associé et affichent « Équipe TERRAQ ».
- Ne pas publier **config/config.ini** ni **FrontOffice/views/media** dans Git.

## Limites PHP pour les médias
Le script **Demarrer-TERRAQ-PHP.cmd** configure `upload_max_filesize=26M` et `post_max_size=28M`.
Si vous utilisez Apache, appliquez les mêmes limites dans php.ini puis redémarrez Apache.

## Routes
Les routes `/api/admin/…` sont dans `BackOffice/`, les autres dans `FrontOffice/` (exemple : `FrontOffice/api/blog`).

GET /api/blog?type_id=...&q=... : articles publics (jointure utilisateurs/types_articles).
GET /api/blog/mine : articles du membre connecté.
GET /api/admin/blog : tous les articles (administrateur).
POST /api/blog/manage : CRUD article (agriculteur ou administrateur), CRUD type (administrateur).
POST /api/blog/upload : téléversement sécurisé image/vidéo (multipart/form-data, agriculteur ou administrateur).

## Scénarios de test
1. Un visiteur recherche par nom d'auteur et type.
2. Un agriculteur crée un brouillon et constate qu'il est absent du flux public.
3. Il publie un article avec une image et une vidéo et voit les médias affichés.
4. Il modifie et supprime son propre article, mais ne peut toucher à ceux d'un autre.
5. L'administrateur gère les types et tous les articles.
6. Une image de plus de 5 Mo, une vidéo de plus de 25 Mo, ou un type MIME interdit sont rejetés.

## Nouvelle interface du Blog (Suivi 2)
- Design responsive éditorial, cartes avec catégorie, auteur et médias.
- Chaque carte affiche au plus 300 caractères puis les boutons « Voir plus / Voir moins ».
- Likes persistants MySQL : un like maximum par utilisateur et par article, activation/désactivation.
- Commentaires : lecture publique, publication par utilisateurs connectés (2 à 1000 caractères) et suppression par auteur ou administrateur.
- L'administrateur garde le droit de modifier et supprimer tous les articles.

### Migration après la version précédente
Importer `database/blog-social.sql` dans la base `terraq` existante depuis phpMyAdmin.
Cette migration crée `likes_articles` et `commentaires_articles` sans effacer les articles existants.
Sur une installation neuve, `database/schema.sql` contient déjà ces tables.
Avant toute migration, sauvegarder la base de données.

## Page par défaut
- / ouvre le Blog (FrontOffice/blog.html).
- FrontOffice/index.html garde accès au portail TERRAQ et à la connexion.

