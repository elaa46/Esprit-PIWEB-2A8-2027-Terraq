# TERRAQ — Progression semaine par semaine

Ce fichier résume l'historique Git, semaine par semaine (semaines ISO, du lundi au dimanche).
Chaque ligne donne le module, ce qui a été fait, l'auteur et les commits qui le prouvent.
Le dernier commit de chaque semaine terminée porte un **tag annoté** `semaine-NN` :

```bash
git tag -n9                      # liste des tags avec leur message
git log --oneline semaine-49     # l'historique jusqu'à la fin de la semaine 49
git switch --detach semaine-49   # voir le dépôt tel qu'il était (revenir : git switch main)
```

Membres : Rayen Chihaoui (`rayenchihaoui7`), Mohamed Ali Selmi (`mohamedaliselmi959`), Ahmed Mhadhbi (`AhmedMT02`),
Rayen Rabie (`rayen20007`), Ala Ben Salah (`elaa46`), Narto7 (`Narto7`).

---

## Semaine 48 (23 → 29 novembre 2026) — tag `semaine-48` (`d0be96c`)

| Module | Ce qui a été fait | Auteur | Commits |
|--------|-------------------|--------|---------|
| Catalogue, Boutique, Utilisateurs | Commit initial : les 3 modules en MVC, POO, PDO, FrontOffice et BackOffice | Ala Ben Salah | `7e2ef83` |
| Documentation | Diagramme de cas d'utilisation et diagrammes de classes (UML) | Ala Ben Salah | `d0be96c` |

## Semaine 49 (30 novembre → 6 décembre 2026) — tag `semaine-49` (`0dd0fed`)

| Module | Ce qui a été fait | Auteur | Commits |
|--------|-------------------|--------|---------|
| Catalogue | Envoi du module Produits & Catégories | Rayen Rabie | `3110e2d`, `1956aa6` |
| Pratiques durables | Envoi du module (archive, puis fichiers) | Mohamed Ali Selmi | `160cd98`, `0362b11` |
| Blog | Envoi du module, likes et commentaires, aperçus de 300 caractères, Blog en page d'accueil, correction de la validation du CRUD (branche `fix/blog-crud-validation`) | Narto7 | `f2a79ab`, `2bcea5f`, `609d072`, `1ce5193` |
| Exploitations | Envoi du module Gestion des exploitations (archive) | Rayen Chihaoui | `38f0206` |
| Boutique | Contrôle JavaScript du formulaire de commande, modification de la livraison par le client, export Excel (CSV) des ventes | Ala Ben Salah | `342dc16`, `3067d89`, `aff6c36`, `d9c1890`, `41a105b` |
| Intégration | Ajout des modules des membres dans le dépôt, version finale du Catalogue | Ala Ben Salah | `f92083f`, `04d5269` |
| Intégration | Design commun, portail, barre commune, un seul compte pour tous les modules, rôles | Ala Ben Salah | `111273d`, `9a707da`, `ded1336`, `b3e9efd` |
| Pratiques, Récoltes, Location, Blog | Mise en conformité : MVC, POO, compte commun, jeton CSRF | Ala Ben Salah | `971286d`, `4060c4d`, `d3a22fb`, `1d37a19` |
| Documentation | README de l'intégration, audit de conformité, script SQL unique | Ala Ben Salah | `3242950`, `c9af36a` |
| Registre des récoltes | Rendement des récoltes (pull request #25, branche `feat/rendement-recoltes`) | Ahmed Mhadhbi | `356c4cf`, `0dd0fed` |

## Semaine 50 (7 → 13 décembre 2026) — tag `semaine-50` (`a06bad6`)

| Module | Ce qui a été fait | Auteur | Commits |
|--------|-------------------|--------|---------|
| Pratiques durables | Explication du projet (dans l'historique : `docs/agriculture_durable/`) | Mohamed Ali Selmi | `29decfb` |
| Exploitations | Description de la tâche (dans l'historique : `docs/gestion_agricole/`) | Rayen Chihaoui | `a06bad6` |

## Semaine 51 (14 → 20 décembre 2026) — en cours, le tag `semaine-51` sera posé en fin de semaine

| Module | Ce qui a été fait | Auteur | Commits |
|--------|-------------------|--------|---------|
| Thème commun | Caramel lisible (contraste), barre TERRAQ sur 2 lignes sur mobile, marque de module commune, `prefers-reduced-motion` et focus clavier visible | Ala Ben Salah | `749c09e`, `19ded0d`, `7cde10f`, `ed0fa51`, `fb0f0fb` |
| Location de matériel | Un seul en-tête de module, couleurs du thème, version des fichiers CSS/JS | Ala Ben Salah | `6140a27`, `5bf116d`, `3e1ae48` |
| Boutique | Corrections de l'audit design (caramel, marque, tableaux du BackOffice sur mobile, menu mobile) | Ala Ben Salah | `8aa1820`, `f0b42ba`, `f1cf72c`, `b9d5778`, `06e1f21` |
| Boutique | Tunnel de commande refait (coordonnées du compte, carte, D17, virement), filtres par catégorie, stock faible, « Mes commandes » depuis le compte | Ala Ben Salah | `f7bbf4e`, `22b2ee7`, `ee99a39`, `e8bbb54` |
| Catalogue | Corrections de l'audit design (caramel, marque, aria-label, cibles tactiles, menu mobile) | Ala Ben Salah | `f45b6c3`, `6379ef1`, `1d91519`, `52138fd`, `364fa06`, `38b1744` |
| Utilisateurs | Caramel lisible, marque, menu mobile | Ala Ben Salah | `6893ff0`, `a5da957`, `bb3be4f` |
| Registre des récoltes | Marque commune, couleurs du thème | Ala Ben Salah | `769a2d2`, `f33df02` |
| Exploitations | Un seul en-tête de module | Ala Ben Salah | `21b8e5b` |
| Pratiques durables | Un seul en-tête de module | Ala Ben Salah | `d75d7c1` |
| Blog | Marque commune, en-tête clair, assistant lisible, focus visible | Ala Ben Salah | `d20397e`, `7f82cf9`, `fff631c`, `40fafba` |
| Catalogue ↔ Boutique | Liaison : bouton « Acheter dans la boutique », API JSON du catalogue, encadré « Infos du catalogue » | Ala Ben Salah | `c2f5ab3`, `984756b`, `8148572`, `cbe6952` |
| Dépôt | Organisation du dépôt : racine rangée, README « Architecture MVC », tags de semaine, ce fichier | Ala Ben Salah | branche `module/organisation-depot` |
| Dépôt | Une branche par membre (`membre/<prenom-nom>`), fusion par pull request, `main` protégée, guide Git de l'équipe | Ala Ben Salah | branche `membre/ala-ben-salah` (pull request) |

## Semaine 52 (21 → 27 décembre 2026)

| Module | Ce qui a été fait | Auteur | Commits |
|--------|-------------------|--------|---------|
| Dépôt | Un seul MVC pour tout le projet (`models/`, `controllers/`, `views/`, `config/`), noms de classes en double réglés, guide pour déposer chaque module | Ala Ben Salah | `cac5d7b`, `ae803ba` |
| Boutique, Utilisateurs | Rangés dans le MVC unique, puis `models/` et `controllers/` rangés par module | Ala Ben Salah | `ae803ba` |

---

**Remarque sur les auteurs.** Plusieurs membres ont d'abord envoyé leur module par « Add files via upload » ou en archive .zip. Le code a ensuite été rangé dans le bon dossier par un commit d'intégration. C'est pourquoi `git shortlog -- <dossier>` ne montre souvent que l'auteur de l'intégration : la preuve du travail de chaque membre est son commit d'envoi, cité ci-dessus et dans le README de chaque module.
