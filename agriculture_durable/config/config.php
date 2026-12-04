<?php
/**
 * Configuration générale + bootstrap (session, autoload, helpers)
 */
define('DEBUG', true);

// --- Base de données (XAMPP par défaut) ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'agriculture_durable');
define('DB_USER', 'root');
define('DB_PASS', '');

date_default_timezone_set('Africa/Tunis');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_name('TERRAQ_PRATIQUES'); // intégration : cookie propre à ce module (sinon $_SESSION['user'] serait partagé avec les autres modules)
session_start();

define('BASE_PATH', dirname(__DIR__));
// URL de base détectée automatiquement (ex : /agriculture_durable)
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = BASE_PATH . "/$dir/$class.php";
        if (is_file($file)) { require $file; return; }
    }
});

require BASE_PATH . '/core/helpers.php';
