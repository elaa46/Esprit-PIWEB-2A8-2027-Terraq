# Répartition du travail – Module Gestion des utilisateurs

7 membres, 7 parties de taille équivalente. Chaque partie touche **le modèle, le contrôleur et les vues**
(MVC complet), contient **un contrôle de saisie** et **au moins une règle métier** : chacun peut présenter
« sa » fonctionnalité de bout en bout pendant la validation.

> Remplissez la colonne « Membre » avec vos noms, puis créez une carte par tâche dans le GitHub Project Board.

| # | Partie | Membre | Branche Git |
|---|--------|--------|-------------|
| 1 | Base de données, tableau de bord & journal | | `feature/base-dashboard` |
| 2 | Inscription | | `feature/inscription` |
| 3 | Connexion & sessions sécurisées | | `feature/connexion-sessions` |
| 4 | Mots de passe (oublié, réinitialisation, changement) | | `feature/mots-de-passe` |
| 5 | Profil utilisateur (FrontOffice) | | `feature/profil` |
| 6 | CRUD des utilisateurs (BackOffice) | | `feature/crud-utilisateurs` |
| 7 | Rôles, permissions & contrôle d'accès | | `feature/roles-permissions` |

---

## Détail des 7 parties

### 1. Base de données, tableau de bord & journal
- `database/terraq_utilisateurs.sql` (tables `role`, `permission`, `role_permission`, `utilisateur`, `journal_connexion` + données de démo)
- `config.php` : classe `config` (PDO), fonctions `e()`, `flash()`, `rediriger()`, `ilYa()`
- `FrontOffice/controllers/JournalController.php`
- `BackOffice/controllers/DashboardController.php`, `JournalAdminController.php`
- Vues : `BackOffice/views/pages/dashboard.php`, `journal.php`
- Règle : chaque tentative de connexion est enregistrée (réussie ou non, avec le motif)
- Intégration : `README.md`, fusion des branches sur `main`

### 2. Inscription
- `FrontOffice/models/Utilisateur.php` : attributs + getters/setters ; `UtilisateurController::validerUtilisateur()`, `verifierMotDePasse()`
- `AuthController::inscrire()`
- Vue : `FrontOffice/views/inscription.php` (choix Agriculteur / Client, jauge de force)
- `validation.js` : règles `nom`, `email`, `telephone`, `motdepasse`, `same`, `checked`, jauge de force
- Règles : e-mail unique ; un compte Agriculteur est créé « en attente » de validation

### 3. Connexion & sessions sécurisées
- `config.php` → `demarrerSession()` (cookie HttpOnly / SameSite), `entetesSecurite()`
- `Securite.php` : `ip()`, `navigateur()`, `empreinte()`
- `AuthController::connecter()`, `deconnecter()`, `verifierSession()`
- Vues : `connexion.php`, `deconnexion.php`, `BackOffice/views/pages/signin.php`, `SigninController`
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
- `FrontOffice/views/includes/helpers.php` (avatar à initiales, badges)
- Vues : `index.php` (accueil), `profil.php` (« Mon espace », mes accès, dernières connexions), `profil-modifier.php`
- Règles : l'utilisateur ne peut pas changer son rôle ni son statut ; photo JPG/PNG/WEBP de 1 Mo maximum

### 6. CRUD des utilisateurs (BackOffice)
- `UtilisateurController` : `lister()` (filtres + jointure sur `role`), `getUtilisateur()`, `ajouter()`,
  `changerStatut()`, `supprimer()`, `statistiques()`
- `BackOffice/controllers/UtilisateurAdminController.php`
- Vues : `utilisateurs.php`, `utilisateur-voir.php`, `utilisateur-form.php`
- Règles : toujours un administrateur actif ; on ne se supprime / bloque pas soi-même ;
  un modérateur ne touche pas aux administrateurs

### 7. Rôles, permissions & contrôle d'accès
- `FrontOffice/models/Role.php`, `FrontOffice/controllers/RoleController.php`
- `AuthController::peut()`, `exigerConnexion()`, `exigerPermission()`
- `BackOffice/controllers/Controller.php` (contrôle d'accès commun), `RoleAdminController.php`
- `Securite.php` : jeton CSRF
- Vues : `roles.php` (cartes + matrice), `role-form.php`, `403.php` (FO et BO), `partials/sidebar.php`
- Règles : rôle de base non supprimable ; rôle utilisé non supprimable ; accès administration ⇒ « Voir le tableau de bord »

Fichiers communs (design) : `style.css`, `admin-style.css`, `layout.php`, `partials/`, `includes/` —
chacun ajoute ce qui concerne sa partie.

---

## Travailler avec Git

Chaque membre travaille **sur sa branche, depuis son propre compte GitHub**, pour que ses commits soient à son nom.

```bash
# 1. Une seule fois : récupérer le dépôt
git clone https://github.com/<organisation>/<depot>.git
cd <depot>

# 2. Créer sa branche
git checkout -b feature/inscription

# 3. Travailler, puis enregistrer régulièrement (petits commits clairs)
git add FrontOffice/views/inscription.php FrontOffice/models/Utilisateur.php
git commit -m "Inscription : contrôle de saisie PHP du formulaire"
git push -u origin feature/inscription

# 4. Avant de fusionner : récupérer le travail des autres
git checkout main
git pull
git checkout feature/inscription
git merge main          # régler les conflits s'il y en a, puis commit

# 5. Ouvrir une Pull Request sur GitHub : feature/inscription → main
```

**Ordre de fusion conseillé** (chaque étape laisse l'application fonctionnelle) :
1 → 3 → 7 → 2 → 4 → 5 → 6.

**Exemples de bons messages de commit** : « Connexion : verrouillage après 5 erreurs »,
« Rôles : matrice des permissions », « Profil : upload de la photo ». À éviter : « update », « modif ».

**Le jour de la validation** : sur la machine choisie, `git pull` sur `main`, importer le fichier SQL,
lancer XAMPP, et tester les comptes de démo du README.

---

## GitHub Project Board

Colonnes : **À faire** → **En cours** → **En revue** → **Terminé**.
Une carte (issue) par tâche, assignée au membre et liée à sa branche :

| Membre | Cartes |
|--------|--------|
| 1 | Script SQL et données de démo · Connexion PDO · Tableau de bord · Journal des connexions · README · Fusion des branches |
| 2 | Modèle Utilisateur + validerUtilisateur() · Formulaire d'inscription · Contrôle de saisie JS · Jauge du mot de passe · Règle « agriculteur en attente » |
| 3 | Session sécurisée · Connexion / déconnexion · Verrouillage après 5 erreurs · Expiration 30 min · Empreinte de session |
| 4 | Mot de passe oublié · Lien de réinitialisation · Changement du mot de passe |
| 5 | Accueil · Mon espace · Modifier le profil · Upload de la photo · Complétion du profil |
| 6 | Liste + filtres · Fiche utilisateur · Ajouter / modifier · Bloquer / valider · Supprimer · Règles admin |
| 7 | Modèle Rôle · CRUD des rôles · Permissions (N-N) · Contrôle d'accès · Page 403 · Jeton CSRF |
