# Préparation de la séance notée — CRUD, validation et règles métier

Ce document explique l'implémentation à présenter pour le module **Gestion Agricole**.

## 1. Ce que demande l'enseignante

| Exigence | Implémentation dans Gestion Agricole |
|---|---|
| CRUD de deux entités liées par une jointure | CRUD de `exploitation` et `parcelle`, liées par `parcelle.exploitation_id` |
| Back Office et Front Office | Pages `BackOffice/views/` pour l'administrateur et `FrontOffice/views/` pour l'agriculteur |
| Validation des formulaires | Attributs HTML (`required`, `maxlength`, `min`, `step`), JavaScript dans `FrontOffice/views/assets/js/app.js`, validation serveur dans les contrôleurs PHP |
| Règles métiers simples | Surface positive, surface des parcelles plafonnée par la surface totale, propriété et suppression contrôlées |
| MVC | `FrontOffice/` et `BackOffice/` (`models/`, `views/`, `controllers/`), `config/` |
| POO | Classes `Exploitation`, `Parcelle`, `User` et contrôleurs instanciés |
| PDO | Connexion centralisée dans `config/Database.php`, requêtes préparées dans les contrôleurs |
| Git et GitHub Projects | Commits explicites, branches/PR et tâches à reporter sur le Project Board réel |

## 2. Les deux entités choisies

Nous présentons **Exploitation** et **Parcelle** comme les deux entités liées.

- Une exploitation peut contenir plusieurs parcelles.
- Une parcelle appartient à une seule exploitation.
- La relation est de type **1-N (un-à-plusieurs)**.

Clé étrangère : `parcelle.exploitation_id` référence `exploitation.id`.

### Jointure SQL utilisée

```sql
SELECT
    p.id,
    p.nom AS parcelle,
    p.culture,
    p.surface,
    e.nom AS exploitation,
    u.name AS agriculteur
FROM parcelle p
INNER JOIN exploitation e ON e.id = p.exploitation_id
INNER JOIN users u ON u.id = e.user_id
ORDER BY p.id DESC;
```

Explication :

1. `parcelle p` est la table principale : on veut afficher les parcelles.
2. `INNER JOIN exploitation e` relie chaque parcelle à son exploitation.
3. `INNER JOIN users u` retrouve l'agriculteur propriétaire de l'exploitation.
4. `ON` indique les clés qui relient les tables.

Le contrôleur `ParcelleController::index()` effectue cette jointure. La vue affiche ensuite le nom de l'exploitation et le nom de l'agriculteur.

## 3. Où se trouve le CRUD ?

Les deux contrôleurs sont :

- `FrontOffice/controllers/ExploitationController.php`
- `FrontOffice/controllers/ParcelleController.php`

Chaque contrôleur contient les actions :

| Action | CRUD | Rôle |
|---|---|---|
| `index()` | Read | Liste les enregistrements |
| `create()` | Create (formulaire) | Affiche le formulaire vide |
| `store()` | Create (enregistrement) | Vérifie et insère les données |
| `edit()` | Update (formulaire) | Charge les données à modifier |
| `update()` | Update (enregistrement) | Vérifie et met à jour les données |
| `delete()` | Delete | Supprime l'enregistrement si la règle le permet |

Le CRUD est accessible des deux espaces :

- Back Office : `BackOffice/views/exploitations/` et `BackOffice/views/parcelles/`.
- Front Office : `FrontOffice/views/exploitations/` et `FrontOffice/views/parcelles/`.

Les formulaires des deux espaces utilisent les mêmes actions du routeur `index.php` : il n'y a pas deux logiques métier différentes.

## 4. Déroulement d'une création de parcelle

1. L'agriculteur ouvre `index.php?controller=parcelles&action=create`.
2. `index.php` charge l'environnement, vérifie la session et choisit `ParcelleController`.
3. `ParcelleController::create()` récupère les exploitations accessibles à l'utilisateur.
4. `renderFarmerView()` affiche `FrontOffice/views/parcelles/form.php`.
5. Le formulaire envoie une requête POST vers `index.php?controller=parcelles&action=store`.
6. Le jeton CSRF est vérifié par `index.php`.
7. `ParcelleController::store()` appelle `validatePost()`.
8. `validatePost()` contrôle les champs, vérifie que l'exploitation appartient à l'utilisateur, verrouille l'exploitation, puis calcule la surface déjà occupée.
9. Si la règle métier est respectée, le contrôleur crée un objet `Parcelle` et exécute un `INSERT` PDO préparé.
10. La transaction est validée avec `commit()` puis l'utilisateur est redirigé vers la liste.

## 5. Validation des formulaires

### Côté HTML

Les formulaires utilisent notamment :

- `required` : le champ doit être renseigné.
- `maxlength` : limite la longueur du texte.
- `type="number"` : demande une valeur numérique.
- `min="0.01"` : impose une valeur minimale positive.
- `step="0.01"` : accepte deux chiffres après la virgule.

### Côté JavaScript

Fichier : `FrontOffice/views/assets/js/app.js`.

Le JavaScript :

- empêche les champs texte obligatoires de contenir uniquement des espaces ;
- utilise `checkValidity()` et `reportValidity()` pour afficher les erreurs HTML ;
- vérifie que les nombres sont strictement positifs ;
- compare les deux mots de passe quand le formulaire contient ces champs ;
- demande une confirmation avant une suppression.

Le JavaScript améliore l'expérience utilisateur, mais il peut être désactivé ou contourné. Il ne remplace donc jamais la validation PHP.

### Côté PHP

Fichiers :

- `config/helpers.php` : fonctions `positiveNumber()`, `validText()` et `validChoice()`.
- `FrontOffice/controllers/ExploitationController.php` : validation du propriétaire, du nom, de la localisation et de la surface.
- `FrontOffice/controllers/ParcelleController.php` : validation de l'identifiant de l'exploitation, du nom, de la culture, du type de sol, de la surface et du périmètre.

La validation PHP est obligatoire car une requête HTTP peut être fabriquée sans passer par le formulaire HTML.

## 6. Règles métiers implémentées

### Règle 1 — Une surface doit être positive

La surface d'une exploitation, la surface d'une parcelle et son périmètre doivent être supérieurs à zéro.

### Règle 2 — Une parcelle ne dépasse pas la capacité de l'exploitation

Formule :

`surface déjà utilisée + nouvelle surface <= surface totale de l'exploitation`

Exemple :

- Surface totale : 2 000 m².
- Parcelles existantes : 500 m² + 800 m² = 1 300 m².
- Surface restante : 700 m².
- Une nouvelle parcelle de 600 m² est acceptée.
- Une nouvelle parcelle de 900 m² est refusée.

Lors d'une modification, la surface de la parcelle modifiée est exclue du total avant le nouveau calcul.

### Règle 3 — Un agriculteur ne gère que ses propres données

- Pour une exploitation, l'identifiant du propriétaire vient de la session de l'agriculteur.
- Pour une parcelle, le contrôleur vérifie que l'exploitation sélectionnée appartient à l'agriculteur connecté.
- L'administrateur peut gérer les données de tous les agriculteurs.

### Règle 4 — Une exploitation contenant des parcelles ne peut pas être supprimée

Il faut d'abord supprimer ou déplacer ses parcelles. La clé étrangère SQL `ON DELETE RESTRICT` fournit également une protection au niveau de la base.

### Règle 5 — Une exploitation ne peut pas être réduite sous la surface déjà utilisée

Le contrôleur calcule la somme des surfaces de ses parcelles avant d'accepter la modification.

## 7. Pourquoi utiliser une transaction et FOR UPDATE ?

Lorsqu'une parcelle est créée ou modifiée, le contrôleur démarre une transaction et verrouille la ligne de l'exploitation avec `SELECT ... FOR UPDATE`.

Cela évite que deux opérations simultanées lisent la même surface restante et ajoutent chacune une parcelle qui ferait dépasser la capacité.

- `beginTransaction()` : commence la transaction.
- `commit()` : confirme les changements.
- `rollBack()` : annule la transaction en cas de refus ou d'erreur.

## 8. Pourquoi PDO et les requêtes préparées ?

`config/Database.php` centralise la connexion PDO.

Exemple de requête préparée :

```php
$stmt = $this->db->prepare(
    'SELECT * FROM exploitation WHERE id = :id'
);
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();
```

Le paramètre `:id` reçoit séparément la valeur. On évite ainsi de concaténer directement une donnée utilisateur dans la requête SQL.

## 9. Scénario de démonstration devant l'enseignante

1. Se connecter comme administrateur.
2. Créer un compte agriculteur.
3. Créer une exploitation de 2 000 m² pour cet agriculteur.
4. Se connecter comme agriculteur.
5. Afficher ses exploitations : vérifier que seule son exploitation apparaît.
6. Ajouter une parcelle Fraises de 500 m² et périmètre 100 m.
7. Ajouter une parcelle Tomates de 800 m² et périmètre 140 m.
8. Afficher la liste des parcelles : vérifier que le nom de l'exploitation est affiché grâce à la jointure.
9. Modifier une parcelle et vérifier que les nouvelles valeurs sont affichées.
10. Tenter d'ajouter une parcelle de 900 m² : l'application doit refuser car il ne reste que 700 m².
11. Tenter de réduire la surface totale de l'exploitation à 1 000 m² : l'application doit refuser car 1 300 m² sont déjà occupés.
12. Tenter de supprimer l'exploitation : l'application doit refuser car elle contient encore des parcelles.
13. Supprimer une parcelle, puis vérifier que la suppression fonctionne.
14. Tester les mêmes actions dans le Back Office avec un compte administrateur.

## 10. Matrice de tests à cocher

| Test | Résultat attendu | OK |
|---|---|---|
| Créer une exploitation valide | Enregistrement et retour à la liste | [ ] |
| Afficher les exploitations | Liste filtrée selon le rôle | [ ] |
| Modifier une exploitation | Données actualisées | [ ] |
| Supprimer une exploitation vide | Suppression acceptée | [ ] |
| Supprimer une exploitation avec parcelles | Suppression refusée | [ ] |
| Créer une parcelle valide | Enregistrement accepté | [ ] |
| Afficher les parcelles | Nom de l'exploitation visible via JOIN | [ ] |
| Modifier une parcelle | Données actualisées | [ ] |
| Supprimer une parcelle | Suppression acceptée | [ ] |
| Saisir une surface négative ou nulle | Validation refusée | [ ] |
| Saisir uniquement des espaces dans un champ obligatoire | Validation refusée | [ ] |
| Saisir une culture ou un sol hors liste autorisée | Validation PHP refusée | [ ] |
| Dépasser la surface totale disponible | Validation refusée | [ ] |
| Agriculteur choisissant une exploitation étrangère | Accès refusé | [ ] |
| Accéder à une action sans connexion | Redirection vers connexion | [ ] |
| Envoyer un POST sans jeton CSRF valide | Requête refusée | [ ] |

## 11. Git : commandes et commits à réaliser

À exécuter dans le dépôt Git réel de votre groupe. Ne faites pas de commit avec le compte d'un autre membre.

```bash
git status
git switch -c feature/crud-exploitation-parcelle

git add FrontOffice/controllers/ExploitationController.php BackOffice/views/exploitations FrontOffice/views/exploitations
git commit -m "feat(exploitations): complete CRUD and validation"

git add FrontOffice/controllers/ParcelleController.php BackOffice/views/parcelles FrontOffice/views/parcelles
git commit -m "feat(parcelles): complete CRUD and surface rules"

git add config/helpers.php FrontOffice/views/assets/js/app.js VALIDATION_SEANCE_CRUD.md README.md STRUCTURE_PROJET.txt GITHUB_PROJECT_TASKS.csv
git commit -m "feat(validation): add form and business rule checks"

git status
git push -u origin feature/crud-exploitation-parcelle
```

Ensuite, ouvrez une Pull Request, demandez une revue, testez la branche et fusionnez-la selon le workflow de votre groupe.

## 12. GitHub Projects — tâches à mettre sur le vrai Board

Colonnes proposées : `Todo`, `In Progress`, `Review`, `Done`.

- CRUD Exploitation — Admin + Agriculteur.
- CRUD Parcelle — Admin + Agriculteur.
- Jointure Exploitation / Parcelle / Utilisateur.
- Validation HTML et JavaScript.
- Validation PHP côté serveur.
- Règles métiers de capacité et de propriété.
- Tests des scénarios valides et invalides.
- Revue de code et Pull Request.

Le fichier CSV de suivi ne modifie pas automatiquement le Project Board GitHub. Les tâches doivent être ajoutées ou mises à jour sur le board réel du groupe.

## 13. Présentation courte à dire en français

« Pour cette validation, j'ai choisi deux entités liées : Exploitation et Parcelle. Une exploitation peut contenir plusieurs parcelles, et chaque parcelle appartient à une seule exploitation. La relation est réalisée par la clé étrangère `exploitation_id`.

J'ai implémenté les opérations CRUD des deux entités dans le Back Office pour l'administrateur et dans le Front Office pour l'agriculteur. Les listes utilisent une jointure SQL afin d'afficher les informations de l'exploitation avec chaque parcelle.

Les formulaires sont validés côté HTML et JavaScript pour guider l'utilisateur, puis côté PHP pour garantir la sécurité et la cohérence des données. J'ai ajouté des règles métiers : les surfaces et périmètres doivent être positifs, la somme des surfaces des parcelles ne peut pas dépasser la surface totale de l'exploitation, un agriculteur ne peut gérer que ses propres exploitations, et une exploitation contenant des parcelles ne peut pas être supprimée.

Le projet respecte une architecture MVC simplifiée, utilise la programmation orientée objet pour les classes métier, PDO et des requêtes préparées pour la base de données. Le travail d'équipe est suivi avec des commits significatifs, des Pull Requests et le GitHub Project Board. »

## 14. Limite de vérification

Le code PHP peut être vérifié syntaxiquement sur l'environnement de préparation. Le test complet de fonctionnement doit être réalisé sur votre XAMPP avec Apache, MySQL/MariaDB et l'extension `pdo_mysql` activés. Les commits, Pull Requests et les changements du GitHub Project Board doivent être réalisés sur le compte et le dépôt réels du groupe.
