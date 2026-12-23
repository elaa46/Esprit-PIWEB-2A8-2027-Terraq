# TERRAQ – Plateforme agricole (marché paysan en ligne)

> **Esprit-PIWEB-2A8-2027-Terraq** · Developed at **Esprit School of Engineering – Tunisia** · Academic Year 2026–2027 · PHP 8, MySQL, PDO, MVC, JavaScript

## Overview

This project was developed as part of the **PIWEB – Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

TERRAQ relie les agriculteurs tunisiens et les clients : gestion des exploitations et des parcelles, pratiques durables, registre des récoltes, location de matériel, catalogue de produits, boutique en ligne, gestion des comptes et blog communautaire. Les **8 modules** de l'équipe se rangent dans **un seul MVC** : un **portail commun** (`index.php`), **un seul compte pour tous les modules** (module Utilisateurs, une seule session), des **rôles** qui décident qui ouvre chaque BackOffice, une **barre de navigation commune** et un **design commun**.

## Features

| Module | Dossier des vues | Entités liées par jointure | Base de données | Réalisé par | État |
|--------|------------------|----------------------------|-----------------|-------------|------|
| Boutique | `boutique` | **Commande** (1) → **Vente** (N) | `terraq_market` | Ala Ben Salah (`elaa46`) | ✅ déposé |
| Utilisateurs (**comptes communs**) | `utilisateurs` | **Rôle** (1) → **Utilisateur** (N), Rôle (N) ↔ Permission (N) | `terraq_utilisateurs` | Module commun de l'équipe | ✅ déposé |
| Gestion des exploitations | `exploitations` | **Exploitation** (1) → **Parcelle** (N) | `gestion_agricole` | Rayen Chihaoui (`rayenchihaoui7`) | à déposer |
| Pratiques durables | `pratiques` | **Exploitation** (1) → **Pratique** (N) | `agriculture_durable` | Mohamed Ali Selmi (`mohamedaliselmi959`) | à déposer |
| Registre des récoltes | `recoltes` | **Catégorie** (1) → **Récolte** (N) | `terraq_recoltes` | Ahmed Mhadhbi (`AhmedMT02`) | à déposer |
| Location de matériel | `location` | **Matériel** (1) → **Location** (N) | `terraq_location` | Amen Lachiheb (pseudo GitHub : à compléter) | à déposer |
| Catalogue | `catalogue` | **Catégorie** (1) → **Produit** (N) | `terraq_catalogue` | Rayen Rabie (`rayen20007`) | à déposer |
| Blog | `blog` | **Type** (1) → **Article** (N) | `terraq` | Narto7 | à déposer |

**Un seul MVC pour tout le projet** : les modèles sont dans `models/`, les contrôleurs dans `controllers/`, les vues dans `views/`, et chaque module y a son propre dossier. Chaque membre dépose son module depuis sa branche en suivant [`docs/GUIDE_INTEGRATION.md`](docs/GUIDE_INTEGRATION.md). Les anciennes versions des modules restent dans l'historique Git (commit `d057221`).

Ce que chaque module doit avoir (mails des 16/11, 23/11 et 30/11) :
- **CRUD** des deux entités liées par une **jointure**, en **FrontOffice** et **BackOffice** ;
- **contrôle de saisie** en JavaScript **et** en PHP ;
- **règles métier** simples et une **fonctionnalité avancée** propre au module ;
- **sessions et sécurité** : `password_hash` / `password_verify`, rôles, jeton CSRF, requêtes préparées **PDO**, échappement des sorties ;
- architecture **MVC** en **POO**.

Le détail de chaque module est dans son README : `docs/<module>/README.md`.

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
├── index.php                      ← PORTAIL : une carte par module (« À venir » tant qu'il n'est pas déposé)
├── config/
│   ├── config.php                 ← commun : classe config (PDO), ouvrirModule(), e(), flash(), rediriger()
│   ├── terraq.php                 ← commun : terraqHead(), terraqBarre(), terraqLienPortail()
│   ├── terraq_compte.php          ← COMPTE COMMUN : session TERRAQ, terraqCompte(), terraqExigerRole()
│   ├── Securite.php               ← jeton CSRF et outils de sécurité du module Utilisateurs
│   └── boutique.php, utilisateurs.php ← réglages de chaque module (sa base, ses constantes)
├── models/<module>/               ← M : modèles de chaque module (un nom unique par classe)
├── controllers/
│   ├── FrontOffice/<module>/      ← C : contrôleurs du site public
│   └── BackOffice/<module>/       ← C : contrôleurs de l'administration
├── views/
│   ├── FrontOffice/<module>/      ← V : pages publiques de chaque module (+ commun/ : 403, déconnexion)
│   └── BackOffice/<module>/       ← V : pages d'administration (index.php = routeur ?page=...)
├── assets/
│   ├── css/terraq-theme.css       ← DESIGN COMMUN ; css/modules/*.css : petite adaptation par module
│   └── <module>/                  ← css, js et images du module
├── database/<module>.sql          ← une base par module
└── docs/                          ← guides, diagrammes, README des modules
```

### Comment l'intégration fonctionne
- Tous les modules partagent **un seul MVC** et **une seule classe `config`** ; chacun garde sa propre base : `ouvrirModule('boutique', 'terraq_market')` choisit la base, les adresses et ouvre la session commune.
- **Un seul compte** : les comptes et les rôles sont ceux du module Utilisateurs (`terraq_utilisateurs`). Tous les modules partagent **une seule session PHP** (`TERRAQ`) grâce à `config/terraq_compte.php` : on se connecte une fois, on est connecté partout ; on se déconnecte une fois, on est déconnecté partout.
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

### Liaison entre modules : Catalogue ↔ Boutique
La fiche produit de la Boutique affiche un encadré « Infos du catalogue » (catégorie, origine, saison). Il est rempli par `assets/boutique/js/infos-catalogue.js`, qui appelle l'API JSON du Catalogue : `views/FrontOffice/catalogue/api.php?action=produit&nom=...`.
Tant que le module Catalogue n'est pas déposé, l'encadré n'est pas affiché et la boutique marche seule. Il revient tout seul dès que le Catalogue est là.

### Diagrammes UML

Les diagrammes de **cas d'utilisation** et de **classes** sont dans [`docs/diagrammes/`](docs/diagrammes/) :

![Cas d'utilisation](docs/diagrammes/cas_utilisation.png)

![Diagramme de classes](docs/diagrammes/diagramme_classes.png)

## Contributors

| Membre | GitHub | Module | Branche personnelle |
|--------|--------|--------|---------------------|
| Rayen Chihaoui | `rayenchihaoui7` | exploitations | `membre/rayen-chihaoui` |
| Mohamed Ali Selmi | `mohamedaliselmi959` | pratiques | `membre/mohamed-ali-selmi` |
| Ahmed Mhadhbi | `AhmedMT02` | recoltes | `membre/ahmed-mhadhbi` |
| Amen Lachiheb | *(pseudo à compléter)* | location | `membre/amen-lachiheb` |
| Rayen Rabie | `rayen20007` | catalogue | `membre/rayen-rabie` |
| Ala Ben Salah | `elaa46` | boutique · intégration (portail, thème, compte commun) | `membre/ala-ben-salah` |
| Toute l'équipe (module commun) | | utilisateurs | branche `membre/...` de chacun |
| Narto7 | `Narto7` | blog | `membre/narto7` |

Les tâches sont suivies dans le **GitHub Project Board** : [TERRAQ – Project Board (PIWEB 2A8)](https://github.com/users/elaa46/projects/2) (Todo → In Progress → Done). Chaque tâche est une issue du dépôt.
Le travail réalisé chaque semaine, module par module, est dans [`docs/PROGRESSION.md`](docs/PROGRESSION.md).

## Organisation Git

**Une seule branche par membre (`membre/<prenom-nom>` = son module), fusion dans `main` par pull request avec un merge commit.**

| Membre | Branche | Module |
|--------|---------|--------|
| Rayen Chihaoui | `membre/rayen-chihaoui` | `exploitations` |
| Mohamed Ali Selmi | `membre/mohamed-ali-selmi` | `pratiques` |
| Ahmed Mhadhbi | `membre/ahmed-mhadhbi` | `recoltes` |
| Amen Lachiheb | `membre/amen-lachiheb` | `location` |
| Rayen Rabie | `membre/rayen-rabie` | `catalogue` |
| Ala Ben Salah | `membre/ala-ben-salah` | `boutique` et intégration |
| Narto7 | `membre/narto7` | `blog` |

Le module `utilisateurs` est commun à toute l'équipe : chacun le modifie depuis sa propre branche, après avoir prévenu les autres.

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
5. On ne touche qu'aux fichiers de son module. Pour les fichiers communs (`index.php`, `config/config.php`, `config/terraq*.php`, `assets/css/`), on prévient l'équipe dans la PR.
6. Quand une fonctionnalité marche : on teste le portail, puis on ouvre une **pull request** `membre/<prenom-nom>` → `main` sur GitHub.
7. Interdits : `git push --force`, `rebase` de branches déjà poussées, squash, suppression de `main`, d'une branche `membre/*` ou de commits.

Le pas-à-pas pour l'équipe est dans [`docs/GUIDE_GIT.md`](docs/GUIDE_GIT.md) ; pour déposer son module : [`docs/GUIDE_INTEGRATION.md`](docs/GUIDE_INTEGRATION.md).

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
3. Ouvrir `http://localhost/phpmyadmin` → **Importer** → `database/utilisateurs.sql`, puis `database/boutique.sql` (et le fichier `.sql` de chaque module déposé). Attention : chaque import efface puis recrée la base du module.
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
