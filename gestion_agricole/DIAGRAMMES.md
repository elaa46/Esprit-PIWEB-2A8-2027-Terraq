# Diagrammes UML et base de données

Ces diagrammes sont écrits en Mermaid : GitHub les affiche directement dans l'aperçu Markdown. Les fichiers `.mmd` séparés sont fournis pour réutilisation dans un éditeur Mermaid.

## 1. Diagramme de cas d'utilisation

```mermaid
flowchart LR
  Admin[Administrateur]
  Farmer[Agriculteur]
  Login((Se connecter))
  Register((Créer un compte))
  UserCRUD((Gérer les utilisateurs))
  AllFarms((Consulter toutes les exploitations))
  OwnFarms((Gérer ses exploitations))
  Plots((Gérer les parcelles))
  Stats((Consulter les statistiques))
  Reco((Consulter les suggestions de cultures))
  Admin --> Login
  Farmer --> Register
  Farmer --> Login
  Admin --> UserCRUD
  Admin --> AllFarms
  Admin --> Plots
  Admin --> Stats
  Admin --> Reco
  Farmer --> OwnFarms
  Farmer --> Plots
  Farmer --> Stats
  Farmer --> Reco
```

## 2. Diagramme de classes

```mermaid
classDiagram
  class User {
    -int id
    -string name
    -string email
    -string passwordHash
    -string role
    +getId() int
    +setId(int) void
    +getName() string
    +setName(string) void
    +getEmail() string
    +setEmail(string) void
    +getPasswordHash() string
    +setPasswordHash(string) void
    +getRole() string
    +setRole(string) void
  }
  class Exploitation {
    -int id
    -int userId
    -string nom
    -string localisation
    -float surfaceTotale
    -string description
    +getId() int
    +getUserId() int
    +getNom() string
    +setNom(string) void
    +getLocalisation() string
    +setLocalisation(string) void
    +getSurfaceTotale() float
    +setSurfaceTotale(float) void
  }
  class Parcelle {
    -int id
    -int exploitationId
    -string nom
    -string culture
    -float surface
    -float perimetre
    -string typeSol
    +getId() int
    +getExploitationId() int
    +getNom() string
    +setNom(string) void
    +getCulture() string
    +setCulture(string) void
    +getSurface() float
    +setSurface(float) void
    +getPerimetre() float
    +setPerimetre(float) void
    +getTypeSol() string
    +setTypeSol(string) void
  }
  User "1" --> "0..*" Exploitation : possède
  Exploitation "1" --> "0..*" Parcelle : contient
```

## 3. Modèle relationnel (ERD)

```mermaid
erDiagram
  USERS ||--o{ EXPLOITATION : owns
  EXPLOITATION ||--o{ PARCELLE : contains
  USERS {
    int id PK
    varchar name
    varchar email UK
    varchar password_hash
    enum role
  }
  EXPLOITATION {
    int id PK
    int user_id FK
    varchar nom
    varchar localisation
    decimal surface_totale
    text description
  }
  PARCELLE {
    int id PK
    int exploitation_id FK
    varchar nom
    varchar culture
    decimal surface
    decimal perimetre
    varchar type_sol
  }
```

## 4. Diagrammes séparés

- `use-cases.mmd`
- `classes.mmd`
- `database.mmd`
- Fichiers PlantUML : `use-cases.puml`, `classes.puml`, `database.puml`
