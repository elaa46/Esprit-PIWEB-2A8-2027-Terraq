<?php
/** Échappement HTML (protection XSS) */
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function entry(string $area): string { return BASE_URL . '/' . ($area === 'back' ? 'BackOffice' : 'FrontOffice') . '/index.php'; }

function url(string $area, string $c = 'pratique', string $a = 'index', array $params = []): string {
    $q = array_merge(['c' => $c, 'a' => $a], $params);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== 0);
    return entry($area) . '?' . http_build_query($q);
}

function asset(string $path): string { return BASE_URL . '/FrontOffice/views/assets/' . $path; }

function date_fr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '—'; }

function badge_class(string $statut): string {
    return ['Planifiée' => 'badge-planifiee', 'En cours' => 'badge-en-cours', 'Réalisée' => 'badge-realisee'][$statut] ?? '';
}

function pull_flash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Lien d'en-tête de colonne triable (géré en AJAX par app.js) */
function sort_link(string $col, string $label, array $f, string $area, string $c): string {
    $active = ($f['sort'] ?? '') === $col;
    $dir    = ($active && ($f['dir'] ?? 'asc') === 'asc') ? 'desc' : 'asc';
    $arrow  = $active ? (($f['dir'] ?? 'asc') === 'asc' ? ' ▲' : ' ▼') : '';
    $href   = url($area, $c, 'index', array_merge($f, ['sort' => $col, 'dir' => $dir]));
    return '<a class="sort-link" href="' . e($href) . '" data-sort="' . e($col) . '" data-dir="' . e($dir) . '">'
         . e($label) . $arrow . '</a>';
}

/** Longueur d'une chaîne UTF-8 (fonctionne même sans l'extension mbstring) */
function str_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : (int)preg_match_all('/./us', $s); }

/** Classe CSS de couleur selon la catégorie d'une action durable */
function cat_class(string $categorie): string {
    return ['Eau' => 'cat-eau', 'Sol' => 'cat-sol', 'Biodiversité' => 'cat-biodiversite', 'Énergie' => 'cat-energie'][$categorie] ?? '';
}
