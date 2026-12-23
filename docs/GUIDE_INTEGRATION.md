# Déposer son module dans le MVC unique de TERRAQ

Le dépôt a maintenant **un seul MVC pour tout le projet**. Chaque membre y range **son propre module**, sur **sa propre branche**, avec **son propre compte GitHub**.

L'ancien code n'est pas perdu : il est dans l'historique Git, au commit `d057221`. Les commandes ci-dessous le récupèrent.

## 1. Où va chaque fichier

```
models/<module>/                ← vos modèles (un nom unique par classe)
controllers/FrontOffice/<module>/ ← vos contrôleurs du site public
controllers/BackOffice/<module>/  ← vos contrôleurs de l'administration
views/FrontOffice/<module>/     ← vos pages publiques      (entrée : index.php)
views/BackOffice/<module>/      ← vos pages d'administration (entrée : index.php)
assets/<module>/                ← vos css/, js/, img/
config/<module>.php             ← vos réglages (base de données, constantes)
database/<module>.sql           ← votre base
docs/<module>/                  ← votre README
```

| Votre ancien fichier | Sa nouvelle place |
|---|---|
| `FrontOffice/models/X.php` | `models/<module>/X.php` |
| `FrontOffice/controllers/X.php` | `controllers/FrontOffice/<module>/X.php` |
| `BackOffice/controllers/X.php` | `controllers/BackOffice/<module>/X.php` |
| `FrontOffice/index.php` et `FrontOffice/views/...` | `views/FrontOffice/<module>/...` |
| `BackOffice/index.php` et `BackOffice/views/...` | `views/BackOffice/<module>/...` |
| `FrontOffice/views/assets/...` | `assets/<module>/...` |
| `config.php` | `config/<module>.php` |
| `core/` ou `config/` (Router, helpers...) | `config/<module>/` |

**Modèle à suivre :** la Boutique (`config/boutique.php`, `views/FrontOffice/boutique/`, `views/BackOffice/boutique/`).

## 2. Qui fait quoi

| Membre | Branche | Module (`<module>`) | Base | Ancien dossier | État |
|---|---|---|---|---|---|
| Ala Ben Salah | `membre/ala-ben-salah` | `boutique` | `terraq_market` | `vente_et_ecommerce/` | ✅ déposé |
| Toute l'équipe | | `utilisateurs` (connexion commune) | `terraq_utilisateurs` | `gestion_utilisateurs/` | ✅ déposé |
| Rayen Chihaoui | `membre/rayen-chihaoui` | `exploitations` | `gestion_agricole` | `gestion_agricole/` | à déposer |
| Mohamed Ali Selmi | `membre/mohamed-ali-selmi` | `pratiques` | `agriculture_durable` | `agriculture_durable/` | à déposer |
| Ahmed Mhadhbi | `membre/ahmed-mhadhbi` | `recoltes` | `terraq_recoltes` | `registre_recoltes/` | à déposer |
| Amen Lachiheb | `membre/amen-lachiheb` | `location` | `terraq_location` | `location_materiel/` | à déposer |
| Rayen Rabie | `membre/rayen-rabie` | `catalogue` | `terraq_catalogue` | `produit_et_categorie/` | à déposer |
| Narto7 | `membre/narto7` | `blog` | `terraq` | `blog (article-type)/` | à déposer |

## 3. Les noms en double : qui renomme quoi

Dans un seul MVC, deux classes ne peuvent pas avoir le même nom. Le premier propriétaire garde le nom simple, l'autre ajoute le nom de son module.
**On renomme le fichier ET la classe** (et les `new ...`, `...::`, `extends ...`, `require` qui l'utilisent).

| Nom en double | Garde le nom | Renomme |
|---|---|---|
| `Exploitation` | Exploitations | Pratiques → `ExploitationDurable` |
| `ExploitationController` | Exploitations | Pratiques → `ExploitationDurableController` |
| `Categorie` | Catalogue | Récoltes → `CategorieRecolte` |
| `Produit`, `ProduitController`, `ProduitAdminController` | Catalogue | Boutique → `ProduitBoutique`, `ProduitBoutiqueController`, `ProduitBoutiqueAdminController` ✅ |
| `UserModel` | personne | Boutique → `CompteBoutique` ✅ · Catalogue → `CompteCatalogue` |
| `User` | personne | Exploitations → `UserExploitations` · Blog → `UserBlog` |
| `AuthController` | Utilisateurs ✅ | Boutique → `AuthBoutiqueController` ✅ · Exploitations → `AuthExploitationsController` · Pratiques → `AuthPratiquesController` · Catalogue → `AuthCatalogueController` · Blog → `AuthBlogController` |
| `DashboardController` | personne | `Dashboard<Module>Controller` : `DashboardExploitationsController`, `DashboardPratiquesController`, `DashboardLocationController`, `DashboardCatalogueController` (Boutique et Utilisateurs ✅) |
| `SigninController` | personne | Catalogue → `SigninCatalogueController` (Boutique et Utilisateurs ✅) |
| `Controller` (classe de base) | personne | Pratiques → `ControllerPratiques` · Catalogue → `ControllerCatalogue` (Boutique et Utilisateurs ✅) |
| `Router` | Pratiques | Blog → `RouterBlog` |
| `config`, `Database` | **une seule classe** dans `config/config.php` | tout le monde supprime la sienne |

## 4. Les étapes (pareilles pour tous)

**Module déjà préparé ?** Si vous avez reçu le zip de votre module, les étapes 1 à 4 et 6 sont automatiques : extraire le zip, puis double-cliquer sur `DOUBLE-CLIQUEZ-ICI.bat`. Il reste à cliquer sur « Create pull request » dans la page qui s'ouvre.

### Étape 1 : se mettre à jour

Dans **Git Bash**, à la racine du projet :

```bash
git switch membre/<prenom-nom>
git pull origin membre/<prenom-nom>
git pull origin main
```

### Étape 2 : récupérer son ancien module et le ranger

Copier **son** bloc de la partie 5.

### Étape 3 : écrire `config/<module>.php`

Au début du fichier, il faut seulement :

```php
<?php
require_once __DIR__ . '/config.php';          // partie commune : classe config, session, e(), flash(), rediriger()
ouvrirModule('recoltes', 'terraq_recoltes');   // nom du module, nom de SA base
```

Ensuite :
- **supprimer** de l'ancien fichier : la classe `config` (ou `Database`), les `define('DB_...')`, `calculerBaseUrl()`, `BASE_URL`, `FO_URL`, `BO_URL`, `ASSETS_URL`, `IMG_URL`, `terraqDemarrerSession()` et les en-têtes `header('X-...')` : `ouvrirModule()` le fait déjà ;
- **garder** vos constantes métier, vos fonctions, et `lierCompteTerraq()` si vous l'avez (avec son appel `lierCompteTerraq();` à la fin) ;
- remplacer `Database::getConnection()` par `config::getConnexion()`.

`ouvrirModule()` donne : `FO_URL`, `BO_URL`, `ASSETS_URL`, `IMG_URL`.

### Étape 4 : corriger les chemins

| Depuis | Pour charger | Écrire |
|---|---|---|
| `views/FrontOffice/<module>/index.php` | la configuration | `__DIR__ . '/../../../config/<module>.php'` |
| `views/FrontOffice/<module>/index.php` | un contrôleur | `__DIR__ . '/../../../controllers/FrontOffice/<module>/X.php'` |
| `views/BackOffice/<module>/index.php` | un contrôleur | `__DIR__ . '/../../../controllers/BackOffice/<module>/X.php'` |
| `controllers/FrontOffice/<module>/X.php` | un modèle | `__DIR__ . '/../../../models/<module>/Y.php'` |
| `controllers/BackOffice/<module>/X.php` | un contrôleur du FrontOffice | `__DIR__ . '/../../FrontOffice/<module>/Y.php'` |
| un contrôleur | une vue | `__DIR__ . '/../../../views/FrontOffice/<module>/page.php'` |
| une vue | une image, un css, un js | `<?php echo ASSETS_URL; ?>css/style.css` |

- `assets/terraq.php` et `assets/terraq_compte.php` sont maintenant dans `config/` : `config.php` les charge déjà, on peut supprimer ces `require`.
- `terraqHead('...')` et `terraqBarre('...')` prennent le nouveau nom du module : `terraqHead('recoltes')`.
- Lien vers l'administration des utilisateurs : `terraqUrl('views/BackOffice/utilisateurs/index.php')`.
- Lien vers la boutique : `terraqUrl('views/FrontOffice/boutique/boutique.php')`.

Pour trouver ce qui reste à corriger (exemple avec Récoltes) :

```bash
grep -rnE "registre_recoltes|FrontOffice/views|BackOffice/views|assets/terraq" models controllers views config
```

### Étape 5 : tester

1. Dans phpMyAdmin, **vérifier que sa base existe**. Attention : importer un fichier de `database/` **efface puis recrée** cette base.
2. Ouvrir le portail : la carte du module passe toute seule de « À venir » à « FrontOffice / BackOffice ».
3. Tester avec les bons comptes : ajouter, modifier, supprimer, dans le FrontOffice et le BackOffice.
4. Vérifier que la **Boutique** et la **connexion** marchent encore.

### Étape 6 : envoyer

```bash
git status                       # vérifier : seulement les fichiers de SON module
git add -A models controllers views config assets database docs
git commit -m "feat(recoltes): module Récoltes dans le MVC unique"
git push
```

Puis sur GitHub : **New pull request**, `main` ← `membre/<prenom-nom>`, et **Create a merge commit**. Ne pas supprimer la branche.

**Règle d'équipe :** ne modifiez pas les fichiers des autres, ni les fichiers communs (`index.php`, `config/config.php`, `config/terraq.php`, `config/terraq_compte.php`, `assets/css/terraq-theme.css`), sans prévenir le groupe.

## 5. Les blocs de commandes, membre par membre

Ces blocs déplacent les fichiers et règlent les noms de fichiers. Il reste ensuite à corriger l'intérieur des fichiers (étapes 3 et 4, et les classes de la partie 3).

### Rayen Chihaoui : `exploitations`

```bash
A=gestion_agricole; M=exploitations
git checkout d057221 -- "$A"
mkdir -p models/$M controllers/{FrontOffice,BackOffice}/$M
git mv "$A"/FrontOffice/models/{Exploitation,Parcelle}.php models/$M/
git mv "$A"/FrontOffice/models/User.php models/$M/UserExploitations.php
git mv "$A"/FrontOffice/controllers/AuthController.php controllers/FrontOffice/$M/AuthExploitationsController.php
git mv "$A"/FrontOffice/controllers/DashboardController.php controllers/FrontOffice/$M/DashboardExploitationsController.php
git mv "$A"/FrontOffice/controllers/{ExploitationController,ParcelleController,ReportsController}.php controllers/FrontOffice/$M/
git mv "$A"/BackOffice/controllers/DashboardAdminController.php controllers/BackOffice/$M/DashboardExploitationsAdminController.php
git mv "$A"/BackOffice/controllers/UserController.php controllers/BackOffice/$M/
git mv "$A"/FrontOffice/views/assets/* assets/$M/
git mv "$A"/FrontOffice/views/{auth,dashboard,exploitations,includes,parcelles,reports,layout.php} "$A"/FrontOffice/index.php views/FrontOffice/$M/
git mv "$A"/BackOffice/views/* "$A"/BackOffice/index.php views/BackOffice/$M/
mkdir -p config/$M docs/$M
git mv "$A"/config.php config/$M.php
git mv "$A"/config/{helpers,routeur}.php config/$M/
git mv "$A"/database/gestion_agricole.sql database/$M.sql
git mv "$A"/README.md docs/$M/README.md
git rm -rqf "$A" views/FrontOffice/$M/.gitkeep views/BackOffice/$M/.gitkeep assets/$M/.gitkeep
find "$A" -type d -empty -delete 2>/dev/null
```

À savoir : la classe `Database` disparaît, écrire `config::getConnexion()` à la place de `Database::getConnection()`.

### Mohamed Ali Selmi : `pratiques`

```bash
A=agriculture_durable; M=pratiques
git checkout d057221 -- "$A"
mkdir -p models/$M controllers/{FrontOffice,BackOffice}/$M
git mv "$A"/FrontOffice/models/{Pratique,PratiqueEntite}.php models/$M/
git mv "$A"/FrontOffice/models/Exploitation.php models/$M/ExploitationDurable.php
git mv "$A"/FrontOffice/models/ExploitationEntite.php models/$M/ExploitationDurableEntite.php
git mv "$A"/FrontOffice/controllers/AuthController.php controllers/FrontOffice/$M/AuthPratiquesController.php
git mv "$A"/FrontOffice/controllers/ExploitationController.php controllers/FrontOffice/$M/ExploitationDurableController.php
git mv "$A"/FrontOffice/controllers/PratiqueController.php controllers/FrontOffice/$M/
git mv "$A"/BackOffice/controllers/DashboardController.php controllers/BackOffice/$M/DashboardPratiquesController.php
git mv "$A"/FrontOffice/views/assets/* assets/$M/
git mv "$A"/FrontOffice/views/{exploitations,includes,pratiques,layout.php} "$A"/FrontOffice/index.php views/FrontOffice/$M/
git mv "$A"/BackOffice/views/* "$A"/BackOffice/index.php views/BackOffice/$M/
mkdir -p config/$M docs/$M
git mv "$A"/config.php config/$M.php
git mv "$A"/core/{Auth,Router,helpers}.php config/$M/
git mv "$A"/core/Controller.php config/$M/ControllerPratiques.php
git mv "$A"/database/agriculture_durable.sql database/$M.sql
git mv "$A"/README.md docs/$M/README.md
git rm -rqf "$A" views/FrontOffice/$M/.gitkeep views/BackOffice/$M/.gitkeep assets/$M/.gitkeep
find "$A" -type d -empty -delete 2>/dev/null
```

À savoir : `spl_autoload_register` cherche les classes dans une liste de dossiers. Mettre les nouveaux : `models/pratiques/`, `controllers/FrontOffice/pratiques/`, `controllers/BackOffice/pratiques/`, `config/pratiques/`.

### Ahmed Mhadhbi : `recoltes`

```bash
A=registre_recoltes; M=recoltes
git checkout d057221 -- "$A"
mkdir -p models/$M controllers/{FrontOffice,BackOffice}/$M
git mv "$A"/FrontOffice/models/Recolte.php models/$M/
git mv "$A"/FrontOffice/models/Categorie.php models/$M/CategorieRecolte.php
git mv "$A"/FrontOffice/controllers/{EspaceController,RegistreController}.php controllers/FrontOffice/$M/
git mv "$A"/BackOffice/controllers/AdministrationController.php controllers/BackOffice/$M/
git mv "$A"/FrontOffice/views/assets/* assets/$M/
git mv "$A"/FrontOffice/views/{includes,pages,layout.php} "$A"/FrontOffice/index.php views/FrontOffice/$M/
git mv "$A"/BackOffice/views/* "$A"/BackOffice/index.php views/BackOffice/$M/
mkdir -p docs/$M
git mv "$A"/config.php config/$M.php
git mv "$A"/database/terraq_recoltes.sql database/$M.sql
git mv "$A"/README.md docs/$M/README.md
git rm -rqf "$A" views/FrontOffice/$M/.gitkeep views/BackOffice/$M/.gitkeep assets/$M/.gitkeep
find "$A" -type d -empty -delete 2>/dev/null
```

À savoir : dans `config/recoltes.php`, la fonction `asset()` devient `return ASSETS_URL . $chemin;`. Vos fonctions `e()`, `flash()` et `rediriger()` peuvent rester.

### Amen Lachiheb : `location`

```bash
A=location_materiel; M=location
git checkout d057221 -- "$A"
mkdir -p models/$M controllers/{FrontOffice,BackOffice}/$M
git mv "$A"/FrontOffice/models/{Location,Materiel}.php models/$M/
git mv "$A"/FrontOffice/controllers/{LocationController,MaterielController}.php controllers/FrontOffice/$M/
git mv "$A"/BackOffice/controllers/DashboardController.php controllers/BackOffice/$M/DashboardLocationController.php
git mv "$A"/BackOffice/controllers/{LocationAdminController,MaterielAdminController}.php controllers/BackOffice/$M/
git mv "$A"/FrontOffice/views/assets/* assets/$M/
git mv "$A"/FrontOffice/views/{catalogue,layout,louer,mes-locations}.php "$A"/FrontOffice/views/includes "$A"/FrontOffice/index.php views/FrontOffice/$M/
git mv "$A"/BackOffice/views/* "$A"/BackOffice/index.php views/BackOffice/$M/
mkdir -p docs/$M
git mv "$A"/config.php config/$M.php
git mv "$A"/database/terraq_location.sql database/$M.sql
git mv "$A"/README.md docs/$M/README.md
git rm -rqf "$A" views/FrontOffice/$M/.gitkeep views/BackOffice/$M/.gitkeep assets/$M/.gitkeep
find "$A" -type d -empty -delete 2>/dev/null
```

À savoir : le dossier des css/js dans `config/location.php` devient `__DIR__ . '/../assets/location/'`.

### Rayen Rabie : `catalogue`

```bash
A=produit_et_categorie; M=catalogue
git checkout d057221 -- "$A"
mkdir -p models/$M controllers/{FrontOffice,BackOffice}/$M
git mv "$A"/FrontOffice/models/{Categorie,Produit}.php models/$M/
git mv "$A"/FrontOffice/models/UserModel.php models/$M/CompteCatalogue.php
git mv "$A"/FrontOffice/controllers/AuthController.php controllers/FrontOffice/$M/AuthCatalogueController.php
git mv "$A"/FrontOffice/controllers/{CategorieController,FavorisController,ProduitController}.php controllers/FrontOffice/$M/
git mv "$A"/BackOffice/controllers/Controller.php controllers/BackOffice/$M/ControllerCatalogue.php
git mv "$A"/BackOffice/controllers/DashboardController.php controllers/BackOffice/$M/DashboardCatalogueController.php
git mv "$A"/BackOffice/controllers/SigninController.php controllers/BackOffice/$M/SigninCatalogueController.php
git mv "$A"/BackOffice/controllers/{CategorieAdminController,ProduitAdminController}.php controllers/BackOffice/$M/
git mv "$A"/FrontOffice/views/assets/* assets/$M/
git mv "$A"/BackOffice/views/assets/css/admin-style.css assets/$M/css/
git mv "$A"/BackOffice/views/assets/js/admin.js assets/$M/js/
git mv "$A"/FrontOffice/views/includes "$A"/FrontOffice/views/*.php "$A"/api.php views/FrontOffice/$M/
git mv "$A"/BackOffice/views/{layout.php,pages,partials} "$A"/BackOffice/{index,routes,helpers}.php views/BackOffice/$M/
mkdir -p docs/$M
git mv "$A"/config.php config/$M.php
git mv "$A"/database/terraq_catalogue.sql database/$M.sql
git mv "$A"/README.md docs/$M/README.md
git rm -rqf "$A" views/FrontOffice/$M/.gitkeep views/BackOffice/$M/.gitkeep assets/$M/.gitkeep
find "$A" -type d -empty -delete 2>/dev/null
```

À savoir : `api.php` est attendu à `views/FrontOffice/catalogue/api.php`. Dès qu'il est là, l'encadré « Infos du catalogue » de la Boutique revient tout seul. Dans `lienBoutique()`, mettre la nouvelle adresse de la boutique.

### Narto7 : `blog`

```bash
A="blog (article-type)"; M=blog
git checkout d057221 -- "$A"
mkdir -p models/$M controllers/{FrontOffice,BackOffice}/$M
git mv "$A"/FrontOffice/models/{Agriculture,Article,Blog,BlogSocial,Profile,TypeArticle}.php models/$M/
git mv "$A"/FrontOffice/models/User.php models/$M/UserBlog.php
git mv "$A"/FrontOffice/controllers/AuthController.php controllers/FrontOffice/$M/AuthBlogController.php
git mv "$A"/FrontOffice/controllers/{BlogController,BlogSocialController,ProfileController,assistant,oauth,workspace}.php controllers/FrontOffice/$M/
git mv "$A"/BackOffice/controllers/{AgricultureController,BlogAdminController}.php controllers/BackOffice/$M/
git mv "$A"/FrontOffice/views/* "$A"/FrontOffice/index.php views/FrontOffice/$M/
git mv "$A"/BackOffice/views/* "$A"/BackOffice/index.php views/BackOffice/$M/
mkdir -p config/$M database/$M docs/$M
git mv "$A"/config.php config/$M.php
git mv "$A"/config/* config/$M/
git mv config/$M/Core/Router.php config/$M/Core/RouterBlog.php
git mv "$A"/database/* database/$M/
git mv "$A"/README.md docs/$M/README.md
git rm -rqf "$A" views/FrontOffice/$M/.gitkeep views/BackOffice/$M/.gitkeep assets/$M/.gitkeep
find "$A" -type d -empty -delete 2>/dev/null
```

À savoir : c'est le module le plus différent (pages HTML + API). Le chargement automatique (`config/blog/bootstrap.php`) doit chercher dans `models/blog/`, `controllers/FrontOffice/blog/`, `controllers/BackOffice/blog/` et `config/blog/Core/`. L'ancien `.htaccess` et les adresses `/api/...` sont à adapter au nouveau dossier. Les CSS, JS et images peuvent passer ensuite dans `assets/blog/`.
