# Vérification de conformité des modules (mails du 16/11, 23/11 et 30/11/2026)

Vérification faite au moment de l'intégration (04/12/2026), module par module, à partir du code.
✅ = fait · ⚠️ = partiel · ❌ = absent

## Ce que demandent les mails

| Mail | Exigences |
|------|-----------|
| 16/11 | Diagramme de cas d'utilisation corrigé, diagramme de classes, dépôt GitHub (nomenclature + README), pages intégrées dans le template **avec `includes/`** (head, spinner, navbar, footer, scripts) en **MVC**, tâches dans le Project Board |
| 23/11 | Gestion des utilisateurs (CRUD, rôles, contrôle d'accès), **sécurité et sessions** (workshop), **validation de tous les formulaires** (PHP et/ou JS), travail suivi dans le Project Board, **intégration avec Git** (branches, commits, fusion), tout doit marcher **sur une seule machine**, README complet |
| 30/11 | **CRUD de 2 entités liées par une jointure**, **FrontOffice + BackOffice**, validation JS/PHP, **règles métier simples et avancées**, **MVC + POO + PDO**, commits Git réguliers, Project Board |
| Prof (oral) | Une **fonctionnalité avancée propre à chaque tâche** |

## Tableau récapitulatif

| Exigence | Exploitations<br>`gestion_agricole` | Pratiques<br>`agriculture_durable` | Récoltes<br>`registre_recoltes` | Location<br>`location_materiel` | Blog<br>`blog (article-type)` | Catalogue<br>`produit_et_categorie` | Boutique<br>`vente_et_ecommerce` | Utilisateurs<br>`gestion_utilisateurs` |
|---|---|---|---|---|---|---|---|---|
| 2 entités + jointure (SQL `JOIN`) | ✅ Exploitation → Parcelle | ✅ Exploitation → Pratique | ✅ Catégorie → Récolte | ❌ (jointure seulement dans `schema.sql`, jamais utilisée) | ✅ Type → Article | ✅ Catégorie → Produit | ✅ Commande → Vente | ✅ Rôle → Utilisateur |
| CRUD complet | ✅ | ✅ | ✅ | ⚠️ ajout + suppression, pas de modification | ✅ | ✅ | ✅ | ✅ |
| FrontOffice + BackOffice | ✅ | ✅ | ⚠️ admin seulement par variable d'environnement | ❌ une seule page, pas de BackOffice | ✅ | ✅ | ✅ | ✅ |
| MVC | ✅ | ✅ | ⚠️ 3 fichiers, une seule vue pour tout | ❌ HTML + JavaScript seulement | ✅ (Model / View / Controller) | ✅ | ✅ | ✅ |
| POO (classes, attributs privés, getters/setters) | ✅ | ⚠️ classes sans getters/setters | ⚠️ classes sans getters/setters | ❌ pas de PHP | ⚠️ classes statiques sans getters/setters | ✅ | ✅ | ✅ |
| PDO + requêtes préparées | ✅ | ✅ | ✅ | ❌ données dans le navigateur (`localStorage`) | ✅ | ✅ | ✅ | ✅ |
| Template avec `includes/` (atelier) | ✅ `view/shared/` | ⚠️ layouts, pas de dossier `includes/` | ❌ CSS et HTML dans un seul fichier | ❌ | ⚠️ pages HTML statiques | ✅ | ✅ | ✅ |
| Validation JavaScript | ✅ | ✅ | ⚠️ HTML5 seulement (`required`, `maxlength`) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Validation PHP | ✅ | ✅ | ✅ | ❌ pas de serveur | ✅ | ✅ | ✅ | ✅ |
| Sessions + `password_hash` | ✅ | ✅ | ✅ | ❌ pas de connexion | ✅ | ✅ | ✅ | ✅ |
| Jeton CSRF | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | ✅ |
| Contrôle d'accès par rôle | ✅ admin / agriculteur | ❌ tout compte connecté entre dans le BackOffice | ⚠️ voir plus bas | ❌ | ✅ | ✅ | ✅ | ✅ |
| Règles métier simples | ✅ | ✅ | ✅ | ✅ dates, quantité > 0 | ✅ | ✅ | ✅ | ✅ |
| Règles / fonctionnalité avancée | ✅ alertes de surface, statistiques, conseils | ✅ score de durabilité, actions en retard | ⚠️ filtres et totaux | ⚠️ statut automatique des locations | ✅ médias, likes, commentaires, assistant IA | ✅ favoris | ✅ export Excel des ventes | ✅ journal de sécurité, permissions |
| README du module | ✅ | ✅ | ❌ | ❌ | ⚠️ cite `SUIVI-2.md` qui n'existe pas | ✅ | ✅ | ✅ |
| Script SQL | ✅ | ✅ | ⚠️ tables créées par le code | ⚠️ non utilisé | ✅ | ✅ | ✅ | ✅ |
| Commits Git traçables | ⚠️ 1 envoi d'un ZIP | ⚠️ 2 envois de ZIP | ❌ pas encore dans le dépôt | ❌ pas encore dans le dépôt | ✅ 3 commits | ⚠️ 2 envois | ✅ commits par étape | ✅ |

## Ce qu'il reste à faire, par module

### Gestion des exploitations — `gestion_agricole` (rayenchihaoui7)
Module le plus complet des nouveaux. Il reste seulement :
- faire de vrais commits (le module était envoyé en ZIP) ;
- éviter une 3ᵉ gestion des utilisateurs : la table `users` double le module Utilisateurs (à expliquer à la validation).

### Pratiques durables — `agriculture_durable` (mohamedaliselmi959)
- **Contrôle d'accès** : `Router::dispatch()` vérifie seulement qu'on est connecté. Il faut aussi vérifier `role === 'admin'` avant d'entrer dans le BackOffice (`admin.php`).
- **Jeton CSRF** absent sur tous les formulaires POST (workshop sécurité).
- Modèles sans getters/setters : ajouter des attributs privés + getters/setters (POO demandée).
- Mettre les parties communes du layout dans `views/includes/` (atelier Template).
- Faire de vrais commits (le module était envoyé en ZIP).

### Registre des récoltes — `registre_recoltes` (auteur à compléter)
- **README** et **script SQL** manquants.
- Une seule vue (`views/espace.php`, 465 lignes) avec le CSS dedans : séparer `includes/` (head, navbar, footer) et un fichier CSS (atelier Template).
- L'administration dépend de la variable `TERRAQ_ADMIN_IDS`. Pour l'intégration, elle est réglée dans `registre_recoltes/.htaccess` (le compte n° 10000, soit le premier inscrit, est administrateur). Un vrai champ `role` serait plus clair.
- Pas de validation JavaScript (seulement HTML5).
- Modèle sans getters/setters.
- Pousser le travail sur GitHub avec ses propres commits.

### Location de matériel — `location_materiel` (auteur à compléter)
**Non conforme aux exigences techniques** : c'est une page HTML + JavaScript dont les données restent dans le navigateur.
- Il faut un **back-end PHP en MVC avec PDO** : modèles `Produit` et `Location`, contrôleurs, vues, et utiliser la base décrite dans `schema.sql` (avec la jointure `location JOIN produit`).
- Ajouter la **modification** (le U du CRUD), un **BackOffice**, la **validation PHP**, la connexion/les rôles, un **README**.
- Pousser le travail sur GitHub avec ses propres commits.

### Blog — `blog (article-type)` (Narto7)
- Créer `SUIVI-2.md` (cité dans le README) ou retirer le lien.
- Le blog contient aussi une gestion des utilisateurs (table `utilisateurs`) qui double le module Utilisateurs : à expliquer, ou à brancher sur un seul module.
- Il tourne sur son propre serveur PHP (`Demarrer-TERRAQ-PHP.cmd`, port 3081) et non dans XAMPP/Apache : penser à le lancer avant la validation.

### Catalogue, Boutique, Utilisateurs
Conformes (déjà vérifiés avant l'intégration). Le README de chaque module décrit ses règles métier et sa fonctionnalité avancée.

## Remarques pour toute l'équipe
- **Comptes** : chaque module garde sa propre connexion (5 tables d'utilisateurs différentes). Le mail du 23/11 demande une gestion des utilisateurs commune : la prochaine étape serait que tous les modules utilisent les comptes du module Utilisateurs.
- **Git** : plusieurs modules ont été envoyés en ZIP avec « Add files via upload ». La prof veut des contributions traçables : chaque membre doit faire ses propres commits (et idéalement une branche `feature/...` fusionnée dans `main`).
- **Project Board** : chaque membre doit avoir ses tâches (issues) assignées et à jour (Todo → In Progress → Done).
- **Tuteurs** : vérifier qu'ils sont invités sur le dépôt.
