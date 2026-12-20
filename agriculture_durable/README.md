# TERRAQ – Module « Pratiques durables » (agriculture durable)

CRUD de 2 entités liées par une jointure : **exploitation (1) — (N) pratique**.
Architecture MVC · POO · PDO · Front Office + Back Office · connexion commune TERRAQ (module Utilisateurs) avec rôles.

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `FrontOffice/models/` : `Exploitation.php`, `ExploitationEntite.php`, `Pratique.php`, `PratiqueEntite.php` | réutilise `FrontOffice/models/` |
| **Vue** | `FrontOffice/views/` : `layout`, `pratiques/`, `exploitations/`, `includes/`, `assets/` | `BackOffice/views/` : `layout`, `dashboard`, `exploitations/form`, `pratiques/_table`, `includes/sidebar` |
| **Contrôleur** | `FrontOffice/controllers/` : `PratiqueController.php`, `ExploitationController.php`, `AuthController.php` | `BackOffice/controllers/DashboardController.php` + les contrôleurs du FrontOffice |

- Points d'entrée : `FrontOffice/index.php` et `BackOffice/index.php` (les anciennes adresses `index.php` et `admin.php` y redirigent) · routeur et classes de base : `core/` (`Router.php`, `Controller.php`, `Database.php`)
- **Entités liées par jointure** : **Exploitation** (1) → **Pratique** (N), clé étrangère `pratique.exploitation_id` → `exploitation.id`
- Base de données : `agriculture_durable` (script `database/agriculture_durable.sql`)
- **Auteur** : Mohamed Ali Selmi (`mohamedaliselmi959`) — preuves dans l'historique : `160cd98` (envoi du module, 30/11), `0362b11` (04/12), `29decfb` (explication du projet, 07/12) ; intégration dans TERRAQ : `f92083f`, `971286d`.

## BackOffice : comment il réutilise les vues

L'administrateur fait le **CRUD complet des deux entités** (exploitations et pratiques). Les contrôleurs sont communs : ils reçoivent la zone (`front` ou `back`) du routeur.

- **Contrôle du rôle ADMIN** : `BackOffice/index.php` lance le routeur en zone `back` et `Auth::requireArea('back')` vérifie le rôle à chaque page. Ajouter, modifier ou supprimer une **exploitation** est refusé dans le FrontOffice (`requireBack()`).
- **Choix de la vue** : `Controller::vue()` prend la vue de `BackOffice/views/` si elle existe, sinon la vue partagée de `FrontOffice/views/` (listes, fiches, formulaire d'une pratique).
- **Propre au BackOffice** : le tableau de bord, le formulaire d'une exploitation, le tableau triable des pratiques, le `layout.php` et le menu `includes/sidebar.php`.

## Installation (XAMPP)
1. Copier le dossier `agriculture_durable` dans `C:\xampp\htdocs\`.
2. Démarrer Apache + MySQL, puis importer `database/agriculture_durable.sql` (phpMyAdmin > Importer, ou onglet SQL).
3. Adapter si besoin `config.php` (DB_USER / DB_PASS).
4. Ouvrir :
   - Front Office : http://localhost/agriculture_durable/FrontOffice/
   - Back Office  : http://localhost/agriculture_durable/BackOffice/

## Comptes et rôles (intégration TERRAQ)
- La connexion est **commune à tout TERRAQ** (module Utilisateurs) : ce module n'a plus sa propre table `utilisateur`.
- **FrontOffice** : rôles Agriculteur, Conseiller agricole, Administrateur. **BackOffice** (`BackOffice/`) : rôle **Administrateur** seulement (vérifié à chaque page par `Auth::requireArea()`).
- Comptes de démonstration (mot de passe `Terraq@2026`) : `salma@terraq.tn` (Agriculteur), `admin@terraq.tn` (Administrateur).

## Sécurité
- Jeton **CSRF** dans chaque formulaire POST (`Auth::csrfField()`), vérifié par le routeur avant toute écriture.
- Requêtes préparées PDO, échappement `e()`, session commune HttpOnly/SameSite avec expiration après 30 minutes.

## Structure
- `index.php` / `admin.php` : anciennes adresses, redirigent vers `FrontOffice/` et `BackOffice/`
- `config.php` : base de données, session commune, chargement automatique des classes
- `core/` : code commun aux deux parties (Router, Controller de base, Auth, Database en PDO singleton, helpers)
- `FrontOffice/models/` : ExploitationEntite, PratiqueEntite (POO : attributs privés + getters/setters) ; Exploitation, Pratique (requêtes PDO préparées, jointures, validation)
- `FrontOffice/controllers/` : PratiqueController, ExploitationController, AuthController
- `FrontOffice/views/` : layout, pages `pratiques/` et `exploitations/`, `includes/` (head, navbar, flash, scripts — atelier Intégration Template), `assets/` (CSS du template TERRAQ + `js/app.js` : AJAX et validation)
- `BackOffice/` : `index.php`, `controllers/DashboardController.php`, `views/` (layout, dashboard, formulaire d'exploitation, tableau des pratiques, menu)
- `database/agriculture_durable.sql` : schéma + données de test

## Règles métiers
Simples : titre obligatoire · Planifiée ⇒ pas de date passée · Réalisée ⇒ date obligatoire et non future ·
exploitation obligatoire · nom d'exploitation unique · superficie > 0 · suppression d'une exploitation interdite si elle a des actions.
Avancées : score de durabilité par exploitation (réalisées ÷ total) · détection des actions planifiées en retard · stats par catégorie.
