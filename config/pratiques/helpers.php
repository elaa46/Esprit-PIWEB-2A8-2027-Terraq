<?php
// Petites fonctions du module Pratiques durables. e() et flash() sont communes : voir config/config.php

/** Lit un texte (ou un identifiant) d'un formulaire sans erreur si la valeur est absente ou piégée */
function input_string(array $input, string $key, string $default = ''): string {
    return isset($input[$key]) && is_string($input[$key]) ? $input[$key] : $default;
}

function input_id(array $input, string $key): int {
    $value = filter_var(input_string($input, $key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $value === false ? 0 : $value;
}

/** Pagination : nombre de lignes par page (on en lit une de plus pour savoir s'il y a une page suivante) */
const LIST_PAGE_SIZE = 20;

function list_limit(array $filters): string {
    if (!isset($filters['page'])) return '';
    $offset = (max(1, (int)$filters['page']) - 1) * LIST_PAGE_SIZE;
    return ' LIMIT ' . (LIST_PAGE_SIZE + 1) . ' OFFSET ' . $offset;
}

function entry(string $area): string { return $area === 'back' ? BO_URL : FO_URL . 'index.php'; }

function url(string $area, string $c = 'pratique', string $a = 'index', array $params = []): string {
    $q = array_merge(['c' => $c, 'a' => $a], $params);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== 0);
    return entry($area) . '?' . http_build_query($q);
}

function asset(string $path): string { return ASSETS_URL . $path; }

function date_fr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '—'; }

function badge_class(string $statut): string {
    return ['Planifiée' => 'badge-planifiee', 'En cours' => 'badge-en-cours', 'Réalisée' => 'badge-realisee'][$statut] ?? '';
}

/** Lien d'en-tête de colonne triable (géré en AJAX par app.js) */
function sort_link(string $col, string $label, array $f, string $area, string $c): string {
    $active = ($f['sort'] ?? '') === $col;
    $dir    = ($active && ($f['dir'] ?? 'asc') === 'asc') ? 'desc' : 'asc';
    $arrow  = $active ? (($f['dir'] ?? 'asc') === 'asc' ? ' ▲' : ' ▼') : '';
    $href   = url($area, $c, 'index', array_merge($f, ['sort' => $col, 'dir' => $dir, 'page' => 1]));
    return '<a class="sort-link" href="' . e($href) . '" data-sort="' . e($col) . '" data-dir="' . e($dir) . '">'
         . e($label) . $arrow . '</a>';
}

/** Longueur d'une chaîne UTF-8 (fonctionne même sans l'extension mbstring) */
function str_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : (int)preg_match_all('/./us', $s); }

/** Libellé composé de lettres, chiffres et ponctuation courante. */
function valid_label(string $value, int $minimumLetters): bool {
    return preg_match_all('/\p{L}/u', $value) >= $minimumLetters
        && preg_match("~^[\\p{L}\\p{M}\\p{N}\\p{Zs}'’.,()/%+–-]+$~uD", $value) === 1;
}

/** Classe CSS de couleur selon la catégorie d'une action durable */
function cat_class(string $categorie): string {
    return ['Eau' => 'cat-eau', 'Sol' => 'cat-sol', 'Biodiversité' => 'cat-biodiversite', 'Énergie' => 'cat-energie'][$categorie] ?? '';
}
