<?php
// =========================================================
// Securite : outils de sécurité partagés par le FrontOffice et le BackOffice
// =========================================================

class Securite
{
    // ---------- Protection CSRF ----------
    // Un jeton secret est stocké en session et ajouté à chaque formulaire.
    // Un site pirate ne connaît pas ce jeton : son formulaire sera refusé.

    public static function jetonCsrf()
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));  // valeur aléatoire impossible à deviner
        }
        return $_SESSION['csrf'];
    }

    // Champ caché à mettre dans chaque <form method="post">
    public static function champCsrf()
    {
        return '<input type="hidden" name="csrf" value="' . self::jetonCsrf() . '">';
    }

    public static function verifierCsrf()
    {
        $envoye = $_POST['csrf'] ?? '';  // valeur envoyée par le formulaire
        return is_string($envoye) && hash_equals(self::jetonCsrf(), $envoye);
    }

    // Arrête la requête si le jeton est absent ou faux
    public static function exigerCsrf($pageRetour)
    {
        if (!self::verifierCsrf()) {  // contrôle du jeton CSRF
            flash("La session du formulaire a expiré. Réessayez.", 'error');  // message affiché une seule fois sur la page suivante
            rediriger($pageRetour);  // redirection vers une autre page
        }
    }

    // ---------- Informations sur le visiteur ----------

    public static function ip()
    {
        return substr($_SERVER['REMOTE_ADDR'] ?? 'inconnue', 0, 45);
    }

    // Nom simple du navigateur pour le journal des connexions
    public static function navigateur()
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $cle => $nom) {
            if (strpos($ua, $cle) !== false) return $nom;
        }
        return 'Autre';
    }

    // Empreinte du navigateur : si elle change en cours de session, la session a peut-être été volée
    public static function empreinte()
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');  // empreinte SHA-256
    }
}

?>
