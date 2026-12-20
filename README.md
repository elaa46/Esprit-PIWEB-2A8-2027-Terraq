# TERRAQ – Plateforme agricole (marché paysan en ligne)

> **Esprit-PIWEB-2A8-2027-Terraq** · Developed at **Esprit School of Engineering – Tunisia** · Academic Year 2026–2027 · PHP 8, MySQL, PDO, MVC, JavaScript

## Overview

This project was developed as part of the **PIWEB – Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

TERRAQ relie les agriculteurs tunisiens et les clients : gestion des exploitations et des parcelles, pratiques durables, registre des récoltes, location de matériel, catalogue de produits, boutique en ligne, gestion des comptes et blog communautaire. Les **8 modules** de l'équipe sont **intégrés** dans ce dépôt : un **portail commun** (`index.php`), **un seul compte pour tous les modules** (module Utilisateurs, une seule session), des **rôles** qui décident qui ouvre chaque BackOffice, une **barre de navigation commune** et un **design commun**.

## Features

| Module | Dossier | Entités liées par jointure | Base de données | Réalisé par | Où est le MVC (Modèle · Vue · Contrôleur) |
|--------|---------|----------------------------|-----------------|-------------|-------------------------------------------|
| Gestion des exploitations | [`gestion_agricole/`](gestion_agricole/) | **Exploitation** (1) → **Parcelle** (N) | `gestion_agricole` | Rayen Chihaoui (`rayenchihaoui7`) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |
| Pratiques durables | [`agriculture_durable/`](agriculture_durable/) | **Exploitation** (1) → **Pratique** (N) | `agriculture_durable` | Mohamed Ali Selmi (`mohamedaliselmi959`) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` (+ `core/`) |
| Registre des récoltes | [`registre_recoltes/`](registre_recoltes/) | **Catégorie** (1) → **Récolte** (N) | `terraq_recoltes` | Ahmed Mhadhbi (`AhmedMT02`) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |
| Location de matériel | [`location_materiel/`](location_materiel/) | **Matériel** (1) → **Location** (N) | `terraq_location` | Amen Lachiheb (pseudo GitHub : à compléter) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |
| Catalogue | [`produit_et_categorie/`](produit_et_categorie/) | **Catégorie** (1) → **Produit** (N) | `terraq_catalogue` | Rayen Rabie (`rayen20007`) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |
| Boutique | [`vente_et_ecommerce/`](vente_et_ecommerce/) | **Commande** (1) → **Vente** (N) | `terraq_market` | Ala Ben Salah (`elaa46`) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |
| Utilisateurs (**comptes communs**) | [`gestion_utilisateurs/`](gestion_utilisateurs/) | **Rôle** (1) → **Utilisateur** (N), Rôle (N) ↔ Permission (N) | `terraq_utilisateurs` | Module commun de l'équipe (compte unique et rôles pour toute la plateforme TERRAQ) | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |
| Blog | [`blog (article-type)/`](<blog (article-type)/>) | **Type** (1) → **Article** (N) | `terraq` | Narto7 | `FrontOffice/models/` · `FrontOffice/views/` + `BackOffice/views/` · `FrontOffice/controllers/` + `BackOffice/controllers/` |

Les 8 modules ont la même organisation : un dossier `FrontOffice/` (`controllers/`, `models/`, `views/`) et un dossier `BackOffice/` (`controllers/`, `views/`), qui réutilise les modèles du FrontOffice. La section **« Architecture MVC »** du README de chaque module donne le détail et l'auteur, avec les commits qui le prouvent.

Ce que chaque module doit avoir (mails des 16/11, 23/11 et 30/11) :
- **CRUD** des deux entités liées par une **jointure**, en **FrontOffice** et **BackOffice** ;
- **contrôle de saisie** en JavaScript **et** en PHP ;
- **règles métier** simples et une **fonctionnalité avancée** propre au module ;
- **sessions et sécurité** : `password_hash` / `password_verify`, rôles, jeton CSRF, requêtes préparées **PDO**, échappement des sorties ;
- architecture **MVC** en **POO**.

L'état de chaque module (ce qui est fait et ce qui manque) est dans [`docs/AUDIT_CONFORMITE.md`](docs/AUDIT_CONFORMITE.md).
Le détail de chaque module est dans son propre README.

## Tech Stack

### Frontend
- HTML5, CSS3 (animations, design inspiré de Dribbble)
- JavaScript (validation des formulaires, panier AJAX avec `fetch`)
- Google Fonts

### Backend
- PHP 8 orienté objet (classes, encapsulation, héritage, Singleton)
- Architecture MVC, routeur `index.php?page=` pour le BackOffice
- MySQL / MariaDB avec **PDO** (requêtes préparées)
- XAMPP (Apache + MySQL + phpMyAdmin)

## Architecture

```
Esprit-PIWEB-2A8-2027-Terraq/
├── index.php                  ← PORTAIL : page d'accueil qui relie les 8 modules
├── assets/
│   ├── terraq.php             ← éléments communs : terraqHead(), terraqBarre(), terraqLienPortail()
│   ├── terraq_compte.php      ← COMPTE COMMUN : session TERRAQ, terraqCompte(), terraqExigerRole()
│   ├── deconnexion.php, 403.php ← déconnexion commune, page « accès refusé »
│   └── css/
│       ├── terraq-theme.css   ← DESIGN COMMUN (couleurs, polices, barre, portail)
│       └── modules/*.css      ← petite adaptation de chaque module au design commun
├── database/
│   └── terraq_integration.sql ← toutes les bases en UN SEUL import
├── docs/
│   ├── diagrammes/            ← diagrammes UML (cas d'utilisation, classes)
│   ├── gestion_agricole/      ← description de la tâche (envoyée par le membre)
│   ├── agriculture_durable/   ← explication du projet (envoyée par le membre) et anciens fichiers
│   ├── location_materiel/     ← première version du module (avant le PHP MVC), gardée pour l'historique
│   ├── registre_recoltes/     ← fichiers de la première version du module, gardés pour l'historique
│   ├── blog/                  ← anciens fichiers du module (gestion des comptes), gardés pour l'historique
│   ├── PROGRESSION.md         ← ce qui a été fait chaque semaine, par module et par membre
│   ├── GUIDE_GIT.md           ← une branche par membre, fusion par pull request (pas-à-pas)
│   └── AUDIT_CONFORMITE.md    ← vérification de chaque module par rapport aux mails
├── gestion_agricole/          ← module Exploitations & Parcelles
├── agriculture_durable/       ← module Pratiques durables
├── registre_recoltes/         ← module Registre des récoltes
├── location_materiel/         ← module Location de matériel
├── produit_et_categorie/      ← module Catalogue
├── vente_et_ecommerce/        ← module Boutique
├── gestion_utilisateurs/      ← module Utilisateurs
└── blog (article-type)/       ← module Blog (dans XAMPP grâce à .htaccess)
```

### Comment l'intégration fonctionne
- Chaque module garde **son propre MVC** et sa propre base.
- **Un seul compte** : les comptes et les rôles sont ceux du module Utilisateurs (`terraq_utilisateurs`). Tous les modules partagent **une seule session PHP** (`TERRAQ`) grâce à `assets/terraq_compte.php` : on se connecte une fois, on est connecté partout ; on se déconnecte une fois, on est déconnecté partout.
- **Plus de comptes en double** : Pratiques durables et Récoltes n'ont plus de table d'utilisateurs ; Exploitations, Catalogue, Boutique et Blog **relient** le compte commun à leur table par l'e-mail (pour garder leurs clés étrangères : propriétaire d'une exploitation, auteur d'un article…). Leur page de connexion renvoie vers la connexion commune.
- **Rôles partout** (`terraqExigerRole()`, vérifié à chaque page) :

| Module | FrontOffice | BackOffice |
|---|---|---|
| Exploitations | Agriculteur | Administrateur |
| Pratiques durables | Agriculteur, Conseiller | Administrateur |
| Registre des récoltes | Agriculteur | Administrateur |
| Location de matériel | catalogue public ; louer : Agriculteur, Client | Administrateur |
| Catalogue, Boutique | public (compte pour commander / favoris) | Administrateur |
| Utilisateurs | inscription, connexion, profil | Administrateur, Modérateur |
| Blog | lecture publique ; écrire : membres connectés | Administrateur |

- **Design commun** : `terraqHead('module')` ajoute les polices, `terraq-theme.css` et `css/modules/<module>.css` ; `terraqBarre('module')` affiche la barre commune (modules + compte connecté) ; chaque BackOffice a un lien « ← Portail TERRAQ ».
- Les sites **séparés** (sans intégration) restent dans `htdocs\les taches\produit_et_categorie`, `vente_et_ecommerce` et `gestion_utilisateurs`.
- La vérification de chaque module par rapport aux mails est dans [`docs/AUDIT_CONFORMITE.md`](docs/AUDIT_CONFORMITE.md).

### Liaison entre modules : Catalogue ↔ Boutique
Les modules **Produit et Catégorie** et **Vente et E-commerce** sont reliés **sans être fusionnés** : chacun garde son CRUD, son MVC, sa classe `config` et sa base. Ils ne s'incluent jamais (deux classes `config` = erreur « Cannot declare class config ») : ils communiquent seulement par **un lien** et par **une petite API JSON**.

```
 Module Produit et Catégorie (terraq_catalogue)            Module Vente et E-commerce (terraq_market)
 ┌─────────────────────────────────────────────┐          ┌─────────────────────────────────────────────┐
 │ FrontOffice/views/produit.php (fiche)       │  lien    │ FrontOffice/views/boutique.php?q=<nom>      │
 │ + cartes de la liste  [Acheter] ────────────┼─────────►│ (la recherche existante de la boutique)     │
 │                                             │          │                                             │
 │ api.php  (GET, JSON, lecture seule)         │  fetch   │ FrontOffice/views/produit.php (fiche)       │
 │  ?action=produit&nom=...  ◄─────────────────┼──────────┤ + assets/js/infos-catalogue.js             │
 │  ?action=categories                         │  JSON    │   → encadré « Infos du catalogue »          │
 │  └─ ProduitController::chercherParNom()     ├─────────►│     (caché si l'API ne répond pas)          │
 └─────────────────────────────────────────────┘          └─────────────────────────────────────────────┘
```

- **Lien Catalogue → Boutique** : `lienBoutique($nom)` (dans `produit_et_categorie/config.php`) construit l'adresse avec `terraqUrl()`, donc elle marche quel que soit le dossier dans `htdocs`.
- **API** `produit_et_categorie/api.php` :
  - `?action=produit&nom=Poires` → `{ categorie, couleur, origine, bio, moisDebut, moisFin, deSaison, fiche }`, ou `null` si le produit n'est pas (ou plus) visible dans le catalogue ;
  - `?action=categories` → `[{ id, nom, couleur, nbProduits }]` ;
  - erreurs : `400` (action inconnue, `nom` manquant ou trop long), `405` (autre méthode que GET), `500` (sans détail technique). Requête préparée PDO ; ni prix, ni stock, ni produit caché ne sont exposés.
- **Boutique → API** : `infos-catalogue.js` (fichier `.js` : la CSP interdit le JavaScript inline) lit l'adresse de l'API dans `data-api`, appelle l'API (4 s maximum) et remplit l'encadré avec `textContent`. Si l'API renvoie `null`, une erreur ou ne répond pas, l'encadré reste caché : **chaque module marche toujours seul**.

### Diagrammes UML

Les diagrammes de **cas d'utilisation** et de **classes** sont dans [`docs/diagrammes/`](docs/diagrammes/) :

![Cas d'utilisation](docs/diagrammes/cas_utilisation.png)

![Diagramme de classes](docs/diagrammes/diagramme_classes.png)

## Contributors

| Membre | GitHub | Module | Branche personnelle |
|--------|--------|--------|---------------------|
| Rayen Chihaoui | `rayenchihaoui7` | gestion_agricole | `membre/rayen-chihaoui` |
| Mohamed Ali Selmi | `mohamedaliselmi959` | agriculture_durable | `membre/mohamed-ali-selmi` |
| Ahmed Mhadhbi | `AhmedMT02` | registre_recoltes | `membre/ahmed-mhadhbi` |
| Amen Lachiheb | *(pseudo à compléter)* | location_materiel | `membre/amen-lachiheb` |
| Rayen Rabie | `rayen20007` | produit_et_categorie | `membre/rayen-rabie` |
| Ala Ben Salah | `elaa46` | vente_et_ecommerce · intégration (portail, thème, compte commun) | `membre/ala-ben-salah` |
| Toute l'équipe (module commun) | | gestion_utilisateurs | branche `membre/...` de chacun |
| Narto7 | `Narto7` | blog | `membre/narto7` |

Les tâches sont suivies dans le **GitHub Project Board** : [TERRAQ – Project Board (PIWEB 2A8)](https://github.com/users/elaa46/projects/2) (Todo → In Progress → Done). Chaque tâche est une issue du dépôt.
Le travail réalisé chaque semaine, module par module, est dans [`docs/PROGRESSION.md`](docs/PROGRESSION.md).

## Organisation Git

**Une seule branche par membre (`membre/<prenom-nom>` = son module), fusion dans `main` par pull request avec un merge commit.**

| Membre | Branche | Module |
|--------|---------|--------|
| Rayen Chihaoui | `membre/rayen-chihaoui` | `gestion_agricole/` |
| Mohamed Ali Selmi | `membre/mohamed-ali-selmi` | `agriculture_durable/` |
| Ahmed Mhadhbi | `membre/ahmed-mhadhbi` | `registre_recoltes/` |
| Amen Lachiheb | `membre/amen-lachiheb` | `location_materiel/` |
| Rayen Rabie | `membre/rayen-rabie` | `produit_et_categorie/` |
| Ala Ben Salah | `membre/ala-ben-salah` | `vente_et_ecommerce/` et intégration |
| Narto7 | `membre/narto7` | `blog (article-type)/` |

Le module `gestion_utilisateurs/` est commun à toute l'équipe : chacun le modifie depuis sa propre branche, après avoir prévenu les autres.

```
membre/rayen-chihaoui ──┐
membre/ahmed-mhadhbi ───┤
membre/ala-ben-salah ───┼──► pull request ──► relecture ──► Merge ──► main
membre/...           ───┘
```

- Chaque membre travaille **uniquement sur sa branche** `membre/<prenom-nom>` (tableau ci-dessus), avec **son propre compte GitHub**.
- `main` est **protégée** sur GitHub : on ne peut pas y pousser directement, ni faire de `push --force`, ni la supprimer. Tout passe par une **pull request** (PR).
- Une PR = une fonctionnalité ou une correction. Son titre suit la même règle que les commits (`feat(recoltes): ...`), sa description dit ce qui a été fait et comment le tester.
- On fusionne avec **« Create a merge commit »** (pas de squash, pas de rebase) : chaque commit du membre reste visible dans l'historique de `main`.
- Le dépôt contient seulement `main` et les 7 branches `membre/*`. Les anciennes branches (`module/*`, `feat/*`, `fix/*`) ont été supprimées après leur fusion : leurs commits restent dans l'historique de `main`.

**Règles de travail**
1. Avant de commencer : `git switch membre/<prenom-nom>` puis `git pull origin main` (récupérer le travail des autres).
2. Au moins **un commit par séance**, avec un message clair en français : `feat(module): ...`, `fix(module): ...`, `docs: ...`, puis `git push`.
3. Chacun commit avec **son propre compte GitHub** (`git config user.name` / `user.email`) : l'historique prouve qui a fait quoi.
4. Plus de « Add files via upload » ni de fichiers .zip : on utilise `git add`, `git commit`, `git push`.
5. On ne touche qu'aux fichiers de son module. Pour `assets/` ou `database/` (communs à tous), on prévient l'équipe dans la PR.
6. Quand une fonctionnalité marche : on teste le portail, puis on ouvre une **pull request** `membre/<prenom-nom>` → `main` sur GitHub.
7. Interdits : `git push --force`, `rebase` de branches déjà poussées, squash, suppression de `main`, d'une branche `membre/*` ou de commits.

Le pas-à-pas pour l'équipe est dans [`docs/GUIDE_GIT.md`](docs/GUIDE_GIT.md).

**Progression par semaine** : un tag annoté marque le dernier commit de chaque semaine (`semaine-48`, `semaine-49`, `semaine-50`…). Pour voir le dépôt tel qu'il était : `git switch --detach semaine-49`, puis `git switch main` pour revenir.

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
PIWEB – Projet Technologies Web – 2A8 | 2026–2027

## Getting Started

1. Installer **XAMPP** et démarrer **Apache** et **MySQL**.
2. Mettre le dépôt dans `C:\xampp\htdocs\` (ou dans un sous-dossier, par exemple `htdocs\les taches\`) :
   ```bash
   git clone https://github.com/elaa46/Esprit-PIWEB-2A8-2027-Terraq.git
   ```
3. Ouvrir `http://localhost/phpmyadmin` → **Importer** → `database/terraq_integration.sql` (crée toutes les bases d'un coup).
4. Ouvrir le **portail** : `http://localhost/Esprit-PIWEB-2A8-2027-Terraq/` (ou `http://localhost/les%20taches/Esprit-PIWEB-2A8-2027-Terraq/`).
5. Cliquer sur **Connexion** (en haut) avec un compte de démonstration — mot de passe `Terraq@2026` pour tous :

| Rôle | E-mail |
|---|---|
| Administrateur (tous les BackOffices) | `admin@terraq.tn` |
| Modérateur | `moderateur@terraq.tn` |
| Agriculteur | `salma@terraq.tn`, `ahmed@terraq.tn` |
| Client | `mariem@mail.tn` |
| Conseiller agricole | `bacem@terraq.tn` |

## Acknowledgments

Merci à nos enseignants et tuteurs du module Projet Technologies Web de **Esprit School of Engineering** pour les ateliers (Intégration de template, Sessions et Sécurité) et le suivi hebdomadaire.
