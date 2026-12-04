# Vérification de conformité des modules (mails du 16/11, 23/11 et 30/11/2026)

Première vérification le 04/12/2026, puis **corrections faites pendant l'intégration** (même jour).
✅ = conforme · ⚠️ = à compléter par le membre · ❌ = absent

## Ce que demandent les mails

| Mail | Exigences |
|------|-----------|
| 16/11 | Diagrammes (cas d'utilisation, classes), dépôt GitHub (nomenclature + README), pages intégrées dans le template **avec `includes/`** en **MVC**, tâches dans le Project Board |
| 23/11 | **Gestion des utilisateurs** (CRUD, rôles, contrôle d'accès), **sécurité et sessions**, **validation de tous les formulaires** (PHP et/ou JS), suivi dans le Project Board, **intégration avec Git**, tout doit marcher **sur une seule machine**, README complet |
| 30/11 | **CRUD de 2 entités liées par une jointure**, **FrontOffice + BackOffice**, validation JS/PHP, **règles métier simples et avancées**, **MVC + POO + PDO**, commits Git réguliers, Project Board |
| Prof (oral) | Une **fonctionnalité avancée propre à chaque tâche** |

## Tableau récapitulatif (après corrections)

| Exigence | Exploitations | Pratiques | Récoltes | Location | Blog | Catalogue | Boutique | Utilisateurs |
|---|---|---|---|---|---|---|---|---|
| 2 entités + jointure | ✅ Exploitation → Parcelle | ✅ Exploitation → Pratique | ✅ Catégorie → Récolte | ✅ Matériel → Location | ✅ Type → Article | ✅ Catégorie → Produit | ✅ Commande → Vente | ✅ Rôle → Utilisateur |
| CRUD complet | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| FrontOffice + BackOffice | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| MVC | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| POO (attributs privés, getters/setters) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| PDO + requêtes préparées | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Template avec `includes/` | ✅ | ✅ | ✅ | ✅ | ⚠️ pages HTML (SPA) | ✅ | ✅ | ✅ |
| Validation JavaScript | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Validation PHP | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Compte commun + rôle vérifié à chaque page | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ (c'est lui) |
| Jeton CSRF | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Règles métier simples | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Fonctionnalité avancée propre | ✅ alertes de surface, statistiques, conseils | ✅ score de durabilité, actions en retard | ✅ bilan par catégorie (poids, part en %) | ✅ disponibilité sur la période + montant avec remise | ✅ médias, likes, commentaires | ✅ favoris | ✅ export Excel des ventes | ✅ journal de sécurité, permissions |
| README du module | ✅ | ✅ | ✅ | ✅ | ✅ + `SUIVI-2.md` | ✅ | ✅ | ✅ |
| Script SQL | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Commits Git personnels | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ✅ | ⚠️ | ✅ | ✅ |

## Ce qui a été corrigé

### Tous les modules (intégration)
- **Un seul compte** : connexion, inscription et rôles du module Utilisateurs pour toute la plateforme (`assets/terraq_compte.php`, une seule session `TERRAQ`).
- **Rôles partout** : chaque page vérifie le rôle (`terraqExigerRole()`), chaque BackOffice est réservé à l'Administrateur ; page 403 commune.
- **Comptes en double supprimés ou reliés** : Pratiques et Récoltes n'ont plus de table d'utilisateurs ; Exploitations, Catalogue, Boutique et Blog relient le compte commun à leur table par l'e-mail.

### Pratiques durables — `agriculture_durable`
- Contrôle d'accès par rôle (BackOffice : Administrateur seulement).
- Jeton CSRF dans tous les formulaires POST, vérifié par le routeur.
- Classes POO `ExploitationEntite` et `PratiqueEntite` (getters/setters) utilisées pour l'ajout et la modification.
- Layouts découpés en `views/includes/` (head, navbar, sidebar, flash, scripts).

### Registre des récoltes — `registre_recoltes`
- Réécrit en **MVC propre** : `index.php` (routeur), `controllers/RegistreController.php`, `models/Categorie.php` et `Recolte.php` (getters/setters), `views/includes/` + `views/pages/`, CSS dans `views/assets/css/registre.css`.
- **Validation JavaScript** (`views/assets/js/validation.js`) en plus de la validation PHP.
- **Script SQL** `database/terraq_recoltes.sql` et **README**.
- Administration par le rôle Administrateur (plus besoin de variable d'environnement).
- Fonctionnalité avancée : **bilan par catégorie**.

### Location de matériel — `location_materiel`
- **Reconstruit en PHP MVC avec PDO** (avant : HTML + JavaScript, données dans le navigateur).
- Entités `Materiel` (1) → `Location` (N), CRUD complet, FrontOffice (`index.php`) et BackOffice (`admin.php`).
- Validation JavaScript **et** PHP, CSRF, rôles.
- Fonctionnalité avancée : **disponibilité calculée jour par jour sur la période** et **montant automatique avec remise de 10 % dès 7 jours**.
- Script SQL `database/terraq_location.sql` et README.

### Blog — `blog (article-type)`
- Tourne maintenant **dans XAMPP** comme les autres (`.htaccess` + chemins relatifs).
- Classes POO `Article` et `TypeArticle` (getters/setters).
- `SUIVI-2.md` créé.

## Ce qui reste à faire par l'équipe
- **Commits personnels** : plusieurs modules ont été envoyés en ZIP. Chaque membre doit montrer ses propres commits (idéalement une branche `feature/...` fusionnée dans `main`).
- **Project Board** : une issue par tâche, assignée à son membre, à jour (Todo → In Progress → Done).
- **Auteurs à compléter** dans le README : Registre des récoltes, Location de matériel, Utilisateurs.
- **Blog** : les pages sont des fichiers HTML avec JavaScript (application d'une page) ; si le tuteur exige `includes/` en PHP, il faudra découper ces pages.
