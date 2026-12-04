<?php
// =========================================================
// assets/terraq.php : éléments COMMUNS à tous les modules TERRAQ (intégration)
//
// Chaque module l'inclut avec require_once, puis appelle :
//   terraqHead('nom_du_module')   dans le <head>  → polices + design commun
//   terraqBarre('nom_du_module')  après <body>   → barre commune (FrontOffice)
//   terraqLienPortail()           dans un menu    → lien « Portail TERRAQ » (BackOffice)
// Une seule modification ici change la barre de TOUS les modules.
// =========================================================

// Adresse du projet intégré (ex : /les%20taches/Esprit-PIWEB-2A8-2027-Terraq), calculée toute seule
if (!function_exists('terraqUrl')) {
    function terraqUrl($chemin = '')
    {
        $racine = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''); // dossier htdocs
        $projet = str_replace('\\', '/', dirname(__DIR__));                              // dossier du projet
        $base = '';
        if ($racine !== '' && stripos($projet, $racine) === 0) {                          // projet dans htdocs
            $base = substr($projet, strlen($racine));                                     // ex : "/les taches/Esprit-..."
            $base = implode('/', array_map('rawurlencode', explode('/', $base)));         // espaces → %20
        }
        return $base . '/' . ltrim($chemin, '/');
    }
}

// Liste des modules : clé => [nom affiché, adresse du FrontOffice]
if (!function_exists('terraqModules')) {
    function terraqModules()
    {
        return [
            'gestion_agricole'     => ['Exploitations', terraqUrl('gestion_agricole/')],
            'agriculture_durable'  => ['Pratiques', terraqUrl('agriculture_durable/')],
            'registre_recoltes'    => ['Récoltes', terraqUrl('registre_recoltes/')],
            'location_materiel'    => ['Location', terraqUrl('location_materiel/')],
            'produit_et_categorie' => ['Catalogue', terraqUrl('produit_et_categorie/')],
            'vente_et_ecommerce'   => ['Boutique', terraqUrl('vente_et_ecommerce/')],
            'gestion_utilisateurs' => ['Utilisateurs', terraqUrl('gestion_utilisateurs/')],
            'blog'                 => ['Blog', 'http://127.0.0.1:3081/'], // le blog tourne sur son propre serveur PHP
        ];
    }
}

// <head> : polices Google + design commun + adaptation du module (s'il en a une)
if (!function_exists('terraqHead')) {
    function terraqHead($module)
    {
        $css = __DIR__ . '/css/';
        echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">' . "\n";
        echo '<link rel="stylesheet" href="' . terraqUrl('assets/css/terraq-theme.css') . '?v=' . filemtime($css . 'terraq-theme.css') . '">' . "\n";
        if (is_file($css . 'modules/' . $module . '.css')) {                              // fichier d'adaptation du module
            echo '<link rel="stylesheet" href="' . terraqUrl('assets/css/modules/' . $module . '.css') . '?v=' . filemtime($css . 'modules/' . $module . '.css') . '">' . "\n";
        }
    }
}

// Barre commune en haut des pages : logo + liens vers tous les modules (le module courant est surligné)
if (!function_exists('terraqBarre')) {
    function terraqBarre($module)
    {
        echo '<nav class="terraq-bar" aria-label="Modules TERRAQ"><div class="terraq-bar__inner">';
        echo '<a class="terraq-bar__logo" href="' . terraqUrl('index.php') . '"><span class="terraq-bar__mark">T</span>TERRAQ</a>';
        echo '<div class="terraq-bar__links">';
        foreach (terraqModules() as $cle => $infos) {
            $actif = $cle === $module ? ' is-active' : '';
            echo '<a class="terraq-bar__link' . $actif . '" href="' . htmlspecialchars($infos[1], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($infos[0], ENT_QUOTES, 'UTF-8') . '</a>';
        }
        echo '</div></div></nav>' . "\n";
    }
}

// Petit lien vers le portail, à mettre dans le menu latéral des BackOffices
if (!function_exists('terraqLienPortail')) {
    function terraqLienPortail()
    {
        echo '<a class="terraq-portal-link" href="' . terraqUrl('index.php') . '">← Portail TERRAQ</a>';
    }
}
