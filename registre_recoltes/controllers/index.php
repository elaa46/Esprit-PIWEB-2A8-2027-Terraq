<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Registre.php';

session_name('TERRAQSESSID');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
$_SESSION['terraq_csrf'] = $_SESSION['terraq_csrf'] ?? bin2hex(random_bytes(32));
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

final class RegistreController
{
    private function texte(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    private function identifiant($valeur, bool $facultatif = false): int
    {
        if ($facultatif && ($valeur === null || $valeur === '' || $valeur === '0')) return 0;
        $id = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new DomainException('Identifiant invalide.');
        return (int)$id;
    }

    private function rediriger(string $page, int $owner = 0): void
    {
        $params = ['page' => $page];
        if ($owner > 0) $params['owner'] = $owner;
        header('Location: index.php?' . http_build_query($params), true, 303);
        exit;
    }

    private function verifierToken(): void
    {
        $token = $_POST['token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['terraq_csrf'], $token)) {
            http_response_code(403);
            throw new DomainException('Votre formulaire a expiré. Rechargez la page et réessayez.');
        }
    }

    private function recolteValide(array $categories): array
    {
        $categorie = $this->identifiant($_POST['categorie_id'] ?? null);
        if (!isset($categories[$categorie])) throw new DomainException('Choisissez une catégorie de ce registre.');
        $culture = $this->texte($_POST, 'culture');
        $parcelle = $this->texte($_POST, 'parcelle');
        $notes = $this->texte($_POST, 'notes');
        if (!preg_match('/^.{1,100}$/usD', $culture) || !preg_match('/^.{1,100}$/usD', $parcelle)) {
            throw new DomainException('La culture et la parcelle doivent contenir de 1 à 100 caractères.');
        }
        if (!preg_match('/^.{0,1000}$/usD', $notes)) throw new DomainException('Les observations sont limitées à 1 000 caractères.');
        $date = $this->texte($_POST, 'date_recolte');
        $zone = new DateTimeZone('Europe/Paris');
        $parsed = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $date, $zone) : false;
        $today = new DateTimeImmutable('today', $zone);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01' || $parsed > $today) {
            throw new DomainException('Choisissez une date de récolte valide, au plus tard aujourd’hui.');
        }
        $poids = str_replace(',', '.', $this->texte($_POST, 'poids'));
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $poids) || (float)$poids <= 0) {
            throw new DomainException('Indiquez un poids entre 0,01 et 99 999 999,99 kg, avec deux décimales au maximum.');
        }
        return ['categorie_id' => $categorie, 'culture' => $culture, 'parcelle' => $parcelle,
            'date_recolte' => $date, 'poids' => $poids, 'notes' => $notes];
    }

    private function changerRegistre(Registre $registre, string $action, array $categories, array $recoltes, int $id): string
    {
        if ($action === 'saveHarvest') {
            if ($id && !isset($recoltes[$id])) throw new DomainException('Récolte introuvable.');
            $registre->saveHarvest($id, $this->recolteValide($categories));
            return 'Récolte enregistrée.';
        }
        if ($action === 'deleteHarvest') {
            if (!isset($recoltes[$id])) throw new DomainException('Récolte introuvable.');
            $registre->deleteHarvest($id);
            return 'Récolte supprimée.';
        }
        if ($action === 'saveCategory') {
            if ($id && !isset($categories[$id])) throw new DomainException('Catégorie introuvable.');
            $nom = $this->texte($_POST, 'nom');
            if (!preg_match('/^.{1,60}$/usD', $nom)) throw new DomainException('Le nom de catégorie doit contenir de 1 à 60 caractères.');
            $registre->saveCategory($id, $nom);
            return 'Catégorie enregistrée.';
        }
        if ($action === 'deleteCategory') {
            if (!isset($categories[$id])) throw new DomainException('Catégorie introuvable.');
            $registre->deleteCategory($id);
            return 'Catégorie supprimée.';
        }
        throw new DomainException('Action inconnue.');
    }

    public function executer(): void
    {
        $user = null;
        $admin = $adminMode = false;
        $owner = $id = $edit = 0;
        $owners = $categories = $recoltes = $form = [];
        $error = '';
        $message = $_SESSION['terraq_message_mvc'] ?? '';
        unset($_SESSION['terraq_message_mvc']);
        $requested = $this->texte($_GET, 'page');
        $page = $requested === 'inscription' ? 'inscription' : 'connexion';
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';

        try {
            $db = Registre::connexion();
            $user = Comptes::courant($db);
            if ($post) $this->verifierToken();
            $action = $this->texte($_POST, 'action');
            if (!$user && $post) {
                $form = ['nom' => $this->texte($_POST, 'nom'), 'email' => $this->texte($_POST, 'email')];
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if ($action === 'inscription') {
                    $page = 'inscription';
                    if ($password !== ($_POST['confirmation'] ?? null)) throw new DomainException('Les mots de passe doivent être identiques.');
                    Comptes::inscrire($db, $form['nom'], $form['email'], $password);
                } elseif ($action === 'connexion') {
                    Comptes::connecter($db, $form['email'], $password);
                } else {
                    http_response_code(401);
                    throw new DomainException('Connectez-vous pour continuer.');
                }
                $this->rediriger('accueil');
            }
            if ($user) {
                if ($post && $action === 'deconnexion') {
                    Comptes::sortir();
                    $this->rediriger('connexion');
                }
                $pages = ['accueil','registre','categories','fiche','admin'];
                $page = in_array($requested, $pages, true) ? $requested : 'accueil';
                $owner = (int)$user['id'];
                $adminIds = array_map('trim', explode(',', (string)getenv('TERRAQ_ADMIN_IDS')));
                $admin = in_array((string)$owner, $adminIds, true);
                if (isset($_GET['owner']) || $page === 'admin') {
                    if (!$admin) {
                        $page = 'accueil';
                        http_response_code(403);
                        throw new DomainException('Cet espace est réservé à l’administration.');
                    }
                    $owners = Comptes::liste($db);
                    if (isset($_GET['owner'])) {
                        $selection = $this->identifiant($_GET['owner']);
                        $ids = array_map('intval', array_column($owners, 'id'));
                        if (!in_array($selection, $ids, true)) {
                            $page = 'admin';
                            http_response_code(404);
                            throw new DomainException('Ce registre est introuvable.');
                        }
                        $owner = $selection;
                        $adminMode = true;
                    }
                }
                $registre = new Registre($db, $owner);
                $categories = $registre->categories();
                $recoltes = $registre->recoltes();
                $edit = $this->identifiant($_GET['edit'] ?? null, true);
                $id = $this->identifiant($_GET['id'] ?? null, true);
                if ($post) {
                    $actions = ['saveHarvest'=>'registre','deleteHarvest'=>'registre','saveCategory'=>'categories','deleteCategory'=>'categories'];
                    if (!isset($actions[$action])) throw new DomainException('Action inconnue.');
                    $page = $actions[$action];
                    $edit = $this->identifiant($_POST['id'] ?? null, true);
                    $form = array_filter($_POST, 'is_string');
                    $_SESSION['terraq_message_mvc'] = $this->changerRegistre($registre,$action,$categories,$recoltes,$edit);
                    $this->rediriger($page, $adminMode ? $owner : 0);
                }
                if (($page === 'fiche' && !isset($recoltes[$id])) ||
                    ($edit && $page === 'registre' && !isset($recoltes[$edit])) ||
                    ($edit && $page === 'categories' && !isset($categories[$edit]))) {
                    $page = $page === 'categories' ? 'categories' : 'registre';
                    $edit = 0;
                    http_response_code(404);
                    throw new DomainException('La fiche demandée est introuvable dans ce registre.');
                }
            }
        } catch (DomainException $problem) {
            $error = $problem->getMessage();
        } catch (PDOException $problem) {
            $code = (int)($problem->errorInfo[1] ?? 0);
            if ($code === 1062) {
                $error = 'Ce nom ou cette adresse e-mail existe déjà.';
            } elseif ($code === 1451 || $code === 1452) {
                $error = 'Une récolte doit rester rattachée à une catégorie existante. Réaffectez les récoltes avant de supprimer leur catégorie.';
            } else {
                http_response_code(503);
                error_log('TERRAQ MVC : '.$problem->getMessage());
                $error = 'Connexion à la base impossible. Vérifiez MySQL dans XAMPP et les droits de connexion.';
            }
        }
        $formScreen = $post
            ? in_array($form['action'] ?? '', ['saveCategory', 'saveHarvest'], true)
            : $edit > 0 || $this->texte($_GET, 'mode') === 'form';
        $search = $this->texte($_GET, 'q');
        $categoryFilter = (int)filter_var($this->texte($_GET, 'categorie'), FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        $order = $this->texte($_GET, 'tri');
        if (!in_array($order, ['recent', 'oldest', 'weight'], true)) $order = 'recent';
        $filtered = $recoltes;
        if ($page === 'registre' && !$formScreen) {
            $filtered = array_filter($recoltes, static function ($row) use ($search, $categoryFilter) {
                if ($categoryFilter && (int)$row['categorie_id'] !== $categoryFilter) return false;
                $fields = $row['culture'].' '.$row['parcelle'].' '.$row['nom'];
                return $search === '' || mb_stripos($fields, $search, 0, 'UTF-8') !== false;
            });
            if ($order === 'oldest') $filtered = array_reverse($filtered);
            if ($order === 'weight') {
                usort($filtered, static function ($a, $b) {
                    return (float)$b['poids'] <=> (float)$a['poids']
                        ?: strcmp($b['date_recolte'], $a['date_recolte'])
                        ?: (int)$b['id'] <=> (int)$a['id'];
                });
            }
        }
        $token = $_SESSION['terraq_csrf'];
        require __DIR__ . '/../views/espace.php';
    }
}

(new RegistreController())->executer();
