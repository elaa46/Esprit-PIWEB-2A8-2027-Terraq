# Répartition du travail – Module Gestion des utilisateurs

**Module commun de l'équipe** : compte unique et rôles pour toute la plateforme TERRAQ. Il n'appartient pas à un seul membre.

Le module est découpé en 7 parties. Chaque partie touche **le modèle, le contrôleur et les vues**
(MVC complet), contient **un contrôle de saisie** et **au moins une règle métier** : chacun peut présenter
une fonctionnalité de bout en bout pendant la validation.

| # | Partie |
|---|--------|
| 1 | Base de données, tableau de bord & journal |
| 2 | Inscription |
| 3 | Connexion & sessions sécurisées |
| 4 | Mots de passe (oublié, réinitialisation, changement) |
| 5 | Profil utilisateur (FrontOffice) |
| 6 | CRUD des utilisateurs (BackOffice) |
| 7 | Rôles, permissions & contrôle d'accès |

---

## Détail des 7 parties

### 1. Base de données, tableau de bord & journal
- `database/utilisateurs.sql` (tables `role`, `permission`, `role_permission`, `utilisateur`, `journal_connexion` + données de démo)
- `config/utilisateurs.php` et `config/config.php` : classe `config` (PDO), fonctions `e()`, `flash()`, `rediriger()`, `ilYa()`
- `controllers/FrontOffice/utilisateurs/JournalController.php`
- `controllers/BackOffice/utilisateurs/DashboardUtilisateursController.php`, `JournalAdminController.php`
- Vues : `views/BackOffice/utilisateurs/pages/dashboard.php`, `journal.php`
- Règle : chaque tentative de connexion est enregistrée (réussie ou non, avec le motif)
- Intégration : `README.md`, fusion des branches sur `main`

### 2. Inscription
- `models/utilisateurs/Utilisateur.php` : attributs + getters/setters ; `UtilisateurController::validerUtilisateur()`, `verifierMotDePasse()`
- `AuthController::inscrire()`
- Vue : `views/FrontOffice/utilisateurs/inscription.php` (choix Agriculteur / Client, jauge de force)
- `validation.js` : règles `nom`, `email`, `telephone`, `motdepasse`, `same`, `checked`, jauge de force
- Règles : e-mail unique ; un compte Agriculteur est créé « en attente » de validation

### 3. Connexion & sessions sécurisées
- `config/utilisateurs.php` et `config/config.php` → `terraqDemarrerSession()` (cookie HttpOnly / SameSite), `entetesSecurite()`
- `config/Securite.php` : `ip()`, `navigateur()`, `empreinte()`
- `AuthController::connecter()`, `deconnecter()`, `verifierSession()`
- Vues : `connexion.php`, `deconnexion.php`, `views/BackOffice/utilisateurs/pages/signin.php`, `SigninUtilisateursController`
- Règles : verrouillage 15 min après 5 erreurs ; déconnexion après 30 min ; compte bloqué / en attente refusé ;
  session refusée si le navigateur change

### 4. Mots de passe
- `AuthController::demanderReinitialisation()`, `utilisateurDuJeton()`, `nouveauMotDePasse()`, `changerMotDePasse()`
- `UtilisateurController::modifierMotDePasse()`
- Vues : `mot-de-passe-oublie.php`, `reinitialiser.php`, `mot-de-passe.php`
- Règles : jeton aléatoire stocké haché, valable 30 min, utilisable une seule fois ; l'ancien mot de passe est
  demandé ; le nouveau doit être différent

### 5. Profil utilisateur (FrontOffice)
- `UtilisateurController::modifier()`, `modifierAvatar()`, `uploadAvatar()`, `completionProfil()`
- `views/FrontOffice/utilisateurs/includes/helpers.php` (avatar à initiales, badges)
- Vues : `index.php` (accueil), `profil.php` (« Mon espace », mes accès, dernières connexions), `profil-modifier.php`
- Règles : l'utilisateur ne peut pas changer son rôle ni son statut ; photo JPG/PNG/WEBP de 1 Mo maximum

### 6. CRUD des utilisateurs (BackOffice)
- `UtilisateurController` : `lister()` (filtres + jointure sur `role`), `getUtilisateur()`, `ajouter()`,
  `changerStatut()`, `supprimer()`, `statistiques()`
- `controllers/BackOffice/utilisateurs/UtilisateurAdminController.php`
- Vues : `utilisateurs.php`, `utilisateur-voir.php`, `utilisateur-form.php`
- Règles : toujours un administrateur actif ; on ne se supprime / bloque pas soi-même ;
  un modérateur ne touche pas aux administrateurs

### 7. Rôles, permissions & contrôle d'accès
- `models/utilisateurs/Role.php`, `controllers/FrontOffice/utilisateurs/RoleController.php`
- `AuthController::peut()`, `exigerConnexion()`, `exigerPermission()`
- `controllers/BackOffice/utilisateurs/ControllerUtilisateurs.php` (contrôle d'accès commun), `RoleAdminController.php`
- `config/Securite.php` : jeton CSRF
- Vues : `roles.php` (cartes + matrice), `role-form.php`, `403.php` (FO et BO), `partials/sidebar.php`
- Règles : rôle de base non supprimable ; rôle utilisé non supprimable ; accès administration ⇒ « Voir le tableau de bord »

Fichiers communs (design) : `style.css`, `admin-style.css`, `layout.php`, `partials/`, `includes/` —
chacun ajoute ce qui concerne sa partie.

---

## Travailler avec Git

Les règles sont les mêmes pour tout le dépôt : une branche par membre (`membre/<prenom-nom>`) et fusion dans `main` par pull request.
Le pas-à-pas est dans [`docs/GUIDE_GIT.md`](../GUIDE_GIT.md).

Comme ce module est commun, on prévient l'équipe dans la pull request avant de le modifier.

---

## GitHub Project Board

Colonnes : **À faire** → **En cours** → **En revue** → **Terminé**.
Une carte (issue) par tâche, assignée au membre qui la réalise :

| Partie | Cartes |
|--------|--------|
| 1 | Script SQL et données de démo · Connexion PDO · Tableau de bord · Journal des connexions · README · Fusion des branches |
| 2 | Modèle Utilisateur + validerUtilisateur() · Formulaire d'inscription · Contrôle de saisie JS · Jauge du mot de passe · Règle « agriculteur en attente » |
| 3 | Session sécurisée · Connexion / déconnexion · Verrouillage après 5 erreurs · Expiration 30 min · Empreinte de session |
| 4 | Mot de passe oublié · Lien de réinitialisation · Changement du mot de passe |
| 5 | Accueil · Mon espace · Modifier le profil · Upload de la photo · Complétion du profil |
| 6 | Liste + filtres · Fiche utilisateur · Ajouter / modifier · Bloquer / valider · Supprimer · Règles admin |
| 7 | Modèle Rôle · CRUD des rôles · Permissions (N-N) · Contrôle d'accès · Page 403 · Jeton CSRF |
