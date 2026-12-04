<?php
declare(strict_types=1);

/** Modèle du registre. Toutes les opérations sont limitées à un propriétaire. */
final class Registre
{
    private $db;
    private $owner;

    public function __construct(PDO $db, int $owner)
    {
        if ($owner < 1) throw new DomainException('Agriculteur inconnu.');
        $this->db = $db;
        $this->owner = $owner;
    }

    public static function connexion(): PDO
    {
        $customDsn = getenv('TERRAQ_DSN');
        $server = 'mysql:host=127.0.0.1;charset=utf8mb4';
        $dsn = $customDsn ?: $server . ';dbname=terraq';
        $user = getenv('TERRAQ_DB_USER') ?: 'root';
        $password = (string)getenv('TERRAQ_DB_PASSWORD');
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_FOUND_ROWS => true,
        ];
        try {
            $db = new PDO($dsn, $user, $password, $options);
        } catch (PDOException $e) {
            if ($customDsn || (int)($e->errorInfo[1] ?? 0) !== 1049) throw $e;
            $db = new PDO($server, $user, $password, $options);
            $db->exec('CREATE DATABASE IF NOT EXISTS terraq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $db->exec('USE terraq');
        }
        self::installerTablesManquantes($db);
        return $db;
    }

    private static function installerTablesManquantes(PDO $db): void
    {
        $tables = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
            AND TABLE_NAME IN ('categories_recolte','recoltes','terraq_utilisateurs')")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('categories_recolte', $tables, true)) {
            $db->exec("CREATE TABLE IF NOT EXISTS categories_recolte (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                utilisateur_id INT UNSIGNED NOT NULL, nom VARCHAR(60) NOT NULL,
                UNIQUE (utilisateur_id, nom), UNIQUE (utilisateur_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if (!in_array('recoltes', $tables, true)) {
            $db->exec("CREATE TABLE IF NOT EXISTS recoltes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, utilisateur_id INT UNSIGNED NOT NULL,
                categorie_id INT UNSIGNED NOT NULL, culture VARCHAR(100) NOT NULL,
                parcelle VARCHAR(100) NOT NULL, date_recolte DATE NOT NULL, poids DECIMAL(10,2) NOT NULL,
                notes VARCHAR(1000) NOT NULL DEFAULT '',
                FOREIGN KEY (utilisateur_id,categorie_id) REFERENCES categories_recolte(utilisateur_id,id)
                    ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if (!in_array('terraq_utilisateurs', $tables, true)) {
            // Les anciens numéros de démonstration restent réservés à leurs données.
            $nextId = (int)$db->query('SELECT GREATEST(10000,
                (SELECT COALESCE(MAX(utilisateur_id),0)+1 FROM recoltes),
                (SELECT COALESCE(MAX(utilisateur_id),0)+1 FROM categories_recolte))')->fetchColumn();
            $db->exec("CREATE TABLE IF NOT EXISTS terraq_utilisateurs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(100) NOT NULL,
                email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE,
                mot_de_passe VARCHAR(255) NOT NULL, cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=" . $nextId);
        }
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function categories(): array
    {
        $rows = $this->query('SELECT id, nom FROM categories_recolte WHERE utilisateur_id=? ORDER BY nom',
            [$this->owner])->fetchAll();
        return array_column($rows, null, 'id');
    }

    public function recoltes(): array
    {
        $rows = $this->query('SELECT r.id, r.categorie_id, r.culture, r.parcelle, r.date_recolte, r.poids, r.notes, c.nom
            FROM recoltes r INNER JOIN categories_recolte c ON c.id=r.categorie_id AND c.utilisateur_id=r.utilisateur_id
            WHERE r.utilisateur_id=? ORDER BY r.date_recolte DESC,r.id DESC', [$this->owner])->fetchAll();
        return array_column($rows, null, 'id');
    }

    public function saveHarvest(int $id, array $values): void
    {
        $params = [$values['categorie_id'], $values['culture'], $values['parcelle'],
            $values['date_recolte'], $values['poids'], $values['notes'], $this->owner];
        try {
            if ($id === 0) {
                $this->query('INSERT INTO recoltes (categorie_id,culture,parcelle,date_recolte,poids,notes,utilisateur_id)
                    VALUES (?,?,?,?,?,?,?)', $params);
                return;
            }
            $params[] = $id;
            $result = $this->query('UPDATE recoltes SET categorie_id=?,culture=?,parcelle=?,date_recolte=?,poids=?,notes=?
                WHERE utilisateur_id=? AND id=?', $params);
            if (!$result->rowCount()) throw new DomainException('Récolte introuvable.');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1452) throw new DomainException('Choisissez une catégorie de ce registre.');
            throw $e;
        }
    }

    public function deleteHarvest(int $id): void
    {
        $result = $this->query('DELETE FROM recoltes WHERE utilisateur_id=? AND id=?', [$this->owner, $id]);
        if (!$result->rowCount()) throw new DomainException('Récolte introuvable.');
    }

    public function saveCategory(int $id, string $name): void
    {
        try {
            if ($id === 0) {
                $this->query('INSERT INTO categories_recolte (utilisateur_id,nom) VALUES (?,?)', [$this->owner,$name]);
                return;
            }
            $result = $this->query('UPDATE categories_recolte SET nom=? WHERE utilisateur_id=? AND id=?',
                [$name,$this->owner,$id]);
            if (!$result->rowCount()) throw new DomainException('Catégorie introuvable.');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) throw new DomainException('Cette catégorie existe déjà.');
            throw $e;
        }
    }

    public function deleteCategory(int $id): void
    {
        try {
            $result = $this->query('DELETE FROM categories_recolte WHERE utilisateur_id=? AND id=?', [$this->owner,$id]);
            if (!$result->rowCount()) throw new DomainException('Catégorie introuvable.');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1451) throw new DomainException('Cette catégorie est utilisée. Réaffectez ses récoltes avant de la supprimer.');
            throw $e;
        }
    }
}

/** Comptes et session partagés avec les autres modules TERRAQ. */
final class Comptes
{
    public static function courant(PDO $db): ?array
    {
        $id = $_SESSION['terraq_auth_id'] ?? null;
        if (!is_int($id) || $id < 1 || $id !== ($_SESSION['user_id'] ?? null)) return null;
        $query = $db->prepare('SELECT id,nom,email FROM terraq_utilisateurs WHERE id=?');
        $query->execute([$id]);
        $row = $query->fetch();
        if (!$row) { self::sortir(); return null; }
        $row['id'] = (int)$row['id'];
        return $row;
    }

    public static function inscrire(PDO $db, string $nom, string $email, string $password): void
    {
        $nom = trim($nom);
        $email = strtolower(trim($email));
        if (!preg_match('/\A[^\x00-\x1F\x7F]{1,100}\z/u', $nom)) throw new DomainException('Indiquez un nom de 1 à 100 caractères.');
        if (strlen($email) > 254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Adresse e-mail invalide.');
        if (strlen($password) > 72 || strpos($password, "\0") !== false || !preg_match('/\A.{8,}\z/us', $password)) {
            throw new DomainException('Utilisez un mot de passe de 8 caractères minimum et de 72 octets maximum.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($hash === false) throw new RuntimeException('Impossible de créer le compte.');
        try {
            $query = $db->prepare('INSERT INTO terraq_utilisateurs (nom,email,mot_de_passe) VALUES (?,?,?)');
            $query->execute([$nom,$email,$hash]);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) throw new DomainException('Cette adresse e-mail est déjà utilisée.');
            throw $e;
        }
        self::ouvrir((int)$db->lastInsertId());
    }

    public static function connecter(PDO $db, string $email, string $password): void
    {
        $query = $db->prepare('SELECT id,mot_de_passe FROM terraq_utilisateurs WHERE email=?');
        $query->execute([strtolower(trim($email))]);
        $row = $query->fetch();
        $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (strlen($password)>72 || strpos($password, "\0") !== false ||
            !password_verify($password,$row['mot_de_passe'] ?? $dummy) || !$row) {
            throw new DomainException('Adresse e-mail ou mot de passe incorrect.');
        }
        self::ouvrir((int)$row['id']);
    }

    private static function ouvrir(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION = ['user_id'=>$id,'terraq_auth_id'=>$id,'terraq_csrf'=>bin2hex(random_bytes(32))];
    }

    public static function sortir(): void
    {
        session_regenerate_id(true);
        $_SESSION = ['terraq_csrf'=>bin2hex(random_bytes(32))];
    }

    public static function liste(PDO $db): array
    {
        return array_column($db->query('SELECT id,nom FROM terraq_utilisateurs ORDER BY nom,id')->fetchAll(), null, 'id');
    }
}
