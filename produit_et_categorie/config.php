<?php

// Chemin du module dans htdocs (http://localhost/produit_et_categorie)
define('BASE_URL', '/produit_et_categorie');
define('ASSETS_URL', BASE_URL . '/FrontOffice/views/assets/');
define('IMG_URL', ASSETS_URL . 'img/');
define('IMG_DIR', __DIR__ . '/FrontOffice/views/assets/img/');

// Compte administrateur du BackOffice (démo)
define('ADMIN_EMAIL', 'admin@terraq.tn');
define('ADMIN_PASSWORD', 'admin123');

// Connexion à la base de données (PDO) - même principe que le cours
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=terraq_catalogue;charset=utf8mb4',
                    'root',
                    '',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );
            } catch (Exception $e) {
                die('Erreur de connexion : ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}

// ---------- Petites fonctions utiles partagées par le module ----------

// Échappe un texte avant de l'afficher dans le HTML (protection XSS)
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function prix($montant)
{
    return number_format((float) $montant, 2, ',', ' ') . ' DT';
}

function demarrerSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        // nom de session propre à ce module : il ne partage pas la connexion des autres modules sur localhost
        session_name('TERRAQ_CATALOGUE');
        session_start();
    }
}

// Message affiché une seule fois (toast)
function flash($message = null, $type = 'success')
{
    demarrerSession();
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function rediriger($url)
{
    header('Location: ' . $url);
    exit;
}

// Noms des mois (pour les saisons)
function nomMois($numero, $court = false)
{
    $mois = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $nom = $mois[((int) $numero - 1) % 12];
    return $court ? mb_substr($nom, 0, 3) : $nom;
}

demarrerSession();

?>
