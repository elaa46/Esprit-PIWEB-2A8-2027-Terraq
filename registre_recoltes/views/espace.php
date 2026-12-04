<?php
// Vue unique. Les données et les décisions d’accès proviennent du contrôleur.
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$url = static function (string $destination, array $params = []) use ($adminMode, $owner): string {
    if ($adminMode && in_array($destination, ['accueil', 'registre', 'categories', 'fiche'], true)) {
        $params += ['owner' => $owner];
    }
    return '?' . http_build_query(['page' => $destination] + $params);
};
$hidden = static function (string $action, int $key = 0) use ($h, $token): string {
    return '<input type="hidden" name="token" value="'.$h($token).'">' .
        '<input type="hidden" name="action" value="'.$h($action).'">' .
        '<input type="hidden" name="id" value="'.$key.'">';
};
$value = static function (string $action, string $field, $fallback = '') use ($form) {
    return ($form['action'] ?? '') === $action && isset($form[$field]) && is_scalar($form[$field])
        ? (string)$form[$field] : $fallback;
};
$kg = static function ($weight): string {
    return rtrim(rtrim(number_format((float)$weight, 2, ',', ' '), '0'), ',') . ' kg';
};
$dateFr = static function (string $iso): string {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $iso);
    return $date ? $date->format('d/m/Y') : $iso;
};
$titles = ['accueil'=>'Mon espace','connexion'=>'Se connecter','inscription'=>'Créer mon compte',
    'registre'=>'Mes récoltes','categories'=>'Catégories','fiche'=>'Fiche de récolte','admin'=>'Administration'];
$title = $titles[$page] ?? 'TERRAQ';
if ($adminMode && $page === 'registre') $title = 'Registre des récoltes';
$current = $recoltes[$id] ?? null;
$ownerName = '';
if ($adminMode) {
    foreach ($owners as $person) {
        if ((int)$person['id'] === $owner) $ownerName = $person['nom'];
    }
}
$activePage = $page === 'fiche' ? 'registre' : $page;
$sectionTitle = $title;
if ($formScreen && $page === 'registre') $title = $edit ? 'Modifier la récolte' : 'Ajouter une récolte';
if ($formScreen && $page === 'categories') $title = $edit ? 'Modifier la catégorie' : 'Ajouter une catégorie';
$brand = '<span class="brand-mark" aria-hidden="true">❧</span>TERRAQ';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $h($title) ?> · TERRAQ</title>
<style>
:root {
    color-scheme: light;
    --pine: #143a2f;
    --pine-deep: #0e2d25;
    --leaf: #29654a;
    --sage: #dce8cc;
    --gold: #d4aa60;
    --ink: #22382d;
    --muted: #556458;
    --paper: #f6f6f0;
    --card: #fffefa;
    --line: #d9ded2;
    --line-strong: #a8b9a5;
    --danger: #873b32;
    --radius: 18px;
    --serif: Georgia, Cambria, "Times New Roman", serif;
    font: 16px/1.5 "Segoe UI", system-ui, sans-serif;
    color: var(--ink);
    background: var(--paper);
}
*, *::before, *::after { box-sizing: border-box; }
body { margin: 0; }
button, input, select, textarea { font: inherit; }
button, summary { cursor: pointer; }
a { color: var(--leaf); text-decoration-thickness: 1px; text-underline-offset: .2em; }
a:hover { color: var(--pine-deep); }
:focus-visible { outline: 3px solid #b47817; outline-offset: 3px; }
button:disabled { opacity: .55; cursor: not-allowed; }
.skip { position: fixed; left: 12px; top: -100px; z-index: 20; padding: .65rem 1rem; background: white; border-radius: 8px; }
.skip:focus { top: 12px; }
.app-shell { display: grid; grid-template-columns: 232px minmax(0, 1fr); min-height: 100vh; }
.sidebar {
    position: sticky; top: 0; display: flex; flex-direction: column; gap: .35rem;
    align-self: start; min-height: 100vh; min-height: 100dvh; padding: 1.75rem 1rem 1.25rem;
    color: #fff; background: var(--pine); border-right: 1px solid var(--pine-deep);
}
.brand { display: inline-flex; align-items: center; gap: .65rem; width: fit-content; font-size: 1.35rem; font-weight: 800; letter-spacing: .1em; line-height: 1.2; color: inherit; text-decoration: none; }
.brand:hover { color: inherit; }
.sidebar .brand { padding: .2rem .55rem; }
.brand-mark {
    width: 37px; height: 37px; flex: none; display: inline-grid; place-items: center;
    color: var(--pine); background: #d6e6b7; border-radius: 13px 6px 13px 6px; letter-spacing: 0;
}
.brand-mark svg { width: 24px; height: 24px; }
.nav-label, .eyebrow { margin: 0 0 .45rem; font-size: .73rem; font-weight: 730; letter-spacing: .09em; text-transform: uppercase; }
.nav-label { color: #bbcfba; margin: 1.6rem .65rem .3rem; }
.main-nav { display: grid; gap: .24rem; }
.nav-link, .main-nav a {
    display: flex; align-items: center; gap: .65rem; min-height: 44px; padding: .6rem .8rem;
    border-radius: 9px; color: #ecf3e8; font-size: .93rem; text-decoration: none; overflow-wrap: anywhere;
}
.nav-link svg, .main-nav svg { width: 19px; height: 19px; flex: none; }
.nav-link:hover, .main-nav a:hover { background: #254d3f; color: white; }
.nav-link[aria-current="page"], .main-nav a[aria-current="page"] { background: #dce9c6; color: #173d2c; font-weight: 700; }
.side-account { margin-top: auto; padding: 1rem .55rem .1rem; border-top: 1px solid #426254; overflow-wrap: anywhere; }
.side-account p { margin: .25rem 0; }
.side-account small, .side-account .muted { color: #c5d6c6; }
.side-account button { color: white; border: 1px solid #688576; background: transparent; min-height: 37px; margin-top: .4rem; padding: .35rem .6rem; font-size: .83rem; }
.side-account button:hover { background: #315547; }
.workspace { min-width: 0; }
.topbar, .guest-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .7rem; min-height: 59px; background: var(--card); border-bottom: 1px solid var(--line); padding: .65rem clamp(1rem, 4vw, 3.5rem); }
.breadcrumb { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; font-size: .86rem; color: var(--muted); }
.breadcrumb a { color: var(--leaf); }
.topbar small { color: var(--muted); }
main#contenu { width: 100%; max-width: 1380px; min-width: 0; margin-inline: auto; padding: clamp(1.2rem, 3.1vw, 3.15rem); }
h1, h2, h3 { color: var(--pine); font-family: var(--serif); font-weight: 500; line-height: 1.12; overflow-wrap: anywhere; }
h1 { margin: 0 0 .8rem; font-size: clamp(2rem, 4.5vw, 3.55rem); letter-spacing: -.045em; }
h2 { margin: 0 0 .75rem; font-size: clamp(1.4rem, 2.5vw, 1.95rem); letter-spacing: -.025em; }
h3 { margin: 0 0 .55rem; font-size: 1.32rem; }
p { margin: .4rem 0 1rem; overflow-wrap: anywhere; }
.muted, small, .meta { color: var(--muted); }
.page-heading, .section-title { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-heading { margin: 0 0 1.5rem; }
.section-title { margin-bottom: 1rem; }
.page-heading h1, .section-title h2, .section-title p { margin-bottom: 0; }
.page-heading p { margin: .5rem 0 0; color: var(--muted); }
.eyebrow { color: #516748; }
.hero, .auth-story { position: relative; isolation: isolate; overflow: hidden; border-radius: var(--radius); }
.hero {
    display: grid; grid-template-columns: minmax(0, 1fr) minmax(180px, 32%); align-items: stretch;
    margin-bottom: 1.2rem; border: 1px solid #ced9bf; background: #e4ecd8;
}
.hero-copy { padding: clamp(1.4rem, 3.4vw, 3rem); align-self: center; min-width: 0; }
.hero-copy p:not(.eyebrow) { color: #435740; max-width: 52ch; }
.hero-art {
    position: relative; align-self: stretch; min-height: 155px; overflow: hidden;
    background:
      radial-gradient(circle at 69% 24%, #fae6a9 0 7%, transparent 7.4%),
      linear-gradient(155deg, #cdddc2 0 35%, #acbd93 35.4% 47%, #8ca470 47.4% 57%, #bbc285 57.4% 69%, #557e54 69.4%);
}
.hero-art:empty::after, .auth-story::after {
    content: ""; position: absolute; pointer-events: none; inset: 43% -12% -60% 7%;
    background: repeating-radial-gradient(ellipse at 118% 130%, #779760 0 11px, #577a51 12px 17px, #65875a 18px 25px);
    border-radius: 80% 0 0 0; transform: rotate(-8deg);
}
.hero-art svg { width: 100%; height: 100%; display: block; object-fit: cover; }
.metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 165px), 1fr)); gap: .85rem; margin: 0 0 1.3rem; }
.metric, .panel, .cat-card, .auth-card { min-width: 0; border-radius: var(--radius); background: var(--card); border: 1px solid var(--line); }
.metric { padding: 1rem 1.2rem; border-top: 3px solid #9eae7d; font-variant-numeric: tabular-nums; }
.metric:nth-child(2) { border-top-color: #c5a264; }
.metric:nth-child(3) { border-top-color: #698d76; }
.metric span, .metric dt { display: block; color: var(--muted); font-size: .87rem; }
.metric strong, .metric dd { display: block; margin: .27rem 0 0; color: var(--pine); font: 500 clamp(1.65rem, 3vw, 2.4rem)/1.1 var(--serif); overflow-wrap: anywhere; }
.section-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 1.1rem; align-items: start; }
.panel, .cat-card, .auth-card { padding: clamp(1rem, 2.5vw, 1.75rem); }
.panel { margin-bottom: 1rem; }
.panel > :last-child, .cat-card > :last-child { margin-bottom: 0; }
.panel-head, .actions, .toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: .65rem; }
.actions { margin-top: .85rem; }
.actions form, nav form { margin: 0; }
button, .button {
    display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 42px;
    padding: .55rem .93rem; border: 1px solid var(--pine); border-radius: 8px; background: var(--pine);
    color: #fff; text-decoration: none; font-weight: 650; font-size: .92rem;
}
button:hover, .button:hover { color: white; background: #245440; }
.secondary { color: var(--pine); background: #edf2e6; border-color: #d6dfcf; }
.secondary:hover { color: var(--pine); background: #e0ead6; }
.danger { color: var(--danger); background: #fcf2ec; border-color: #eed9d2; }
.danger:hover { background: #f3e2db; color: #713028; }
.grid, .category-grid { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 205px), 1fr)); align-items: start; }
fieldset { min-width: 0; padding: 1rem; margin: 0 0 1rem; border: 1px solid var(--line); border-radius: 11px; }
legend { padding: 0 .3rem; font-size: .91rem; font-weight: 700; color: var(--pine); }
label { display: grid; gap: .32rem; margin: .65rem 0; font-size: .9rem; font-weight: 650; }
input, select, textarea { min-width: 0; width: 100%; min-height: 42px; padding: .58rem .68rem; color: var(--ink); background: white; border: 1px solid var(--line-strong); border-radius: 7px; }
input[type=checkbox], input[type=radio] { width: auto; min-height: auto; }
textarea { resize: vertical; } input::placeholder, textarea::placeholder { color: #637366; }
.filters { display: flex; align-items: end; flex-wrap: wrap; gap: .7rem; padding: .85rem 1rem; margin-bottom: 1rem; border-radius: 12px; background: #f0f2e9; }
.filters label { flex: 1 1 145px; margin: 0; }
.filters label:first-child { flex-grow: 2; }
summary { font-weight: 700; color: var(--pine); }
details[open] > summary { margin-bottom: .8rem; }
.scroll { overflow: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: .83rem .68rem; text-align: left; border-bottom: 1px solid var(--line); }
th { font-size: .81rem; font-weight: 700; color: #425a48; background: #f1f4eb; }
td { overflow-wrap: anywhere; }
tbody tr:last-child > td { border-bottom: 0; }
.tag, .pill { display: inline-block; max-width: 100%; padding: .16rem .57rem; border-radius: 999px; color: #31533c; background: #e5eedc; font-size: .83rem; font-weight: 600; overflow-wrap: anywhere; }
.list, .item-list { padding: 0; margin: 0; list-style: none; }
.list li, .item-list li, .row-data { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-width: 0; padding: .8rem 0; border-bottom: 1px solid var(--line); overflow-wrap: anywhere; }
.list li:last-child, .item-list li:last-child, .row-data:last-child { border-bottom: none; }
.list .actions, .item-list .actions { margin: 0; }
.detail { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: .6rem 1.6rem; margin: 1.2rem 0; }
.detail dt { font-weight: 650; }
.detail dd { margin: 0; overflow-wrap: anywhere; }
.empty { color: var(--muted); padding: 1.1rem; background: #f4f5ec; border: 1px dashed #bccbb1; border-radius: 10px; }
.flash, .err, .admin-note { margin: 0 0 1rem; padding: .83rem 1rem; border-left: 4px solid #739366; border-radius: 6px; background: #e6efe0; }
.err { border-color: #a24f38; color: #762f20; background: #fcf0e8; }
.admin-note { border-color: #a68238; color: #614d27; background: #f4ecd9; }
.guest-shell { min-height: 100vh; }
.guest-header { padding-block: .9rem; background: #fbfcf5; color: var(--pine); }
.guest-shell main#contenu { max-width: 1050px; }
.auth-layout { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: clamp(.9rem, 3vw, 2.2rem); align-items: stretch; margin: clamp(1rem, 4vw, 3rem) auto; }
.auth-story { padding: clamp(1.5rem, 4vw, 3.1rem); color: #f4f8e9; background: linear-gradient(146deg, #234a37, #45633d); }
.auth-story h1, .auth-story h2, .auth-story .eyebrow { color: #f4f8e9; }
.auth-story > * { position: relative; z-index: 1; }
.auth-story::after { inset: 64% -20% -65% -15%; opacity: .78; z-index: 0; }
.auth-card { align-self: center; width: 100%; padding: clamp(1.25rem, 3vw, 2.2rem); }
.auth-card h1 { font-size: clamp(1.9rem, 3vw, 2.65rem); }
.auth-card label { margin-top: .9rem; }
.auth-card .actions { gap: .8rem; }
@media (min-width: 1600px) { .main-nav { gap: .4rem; } }
@media (max-width: 990px) {
    .app-shell { grid-template-columns: 196px minmax(0,1fr); } .sidebar { padding-inline: .65rem; }
    .section-grid { grid-template-columns: 1fr; gap: 0; }
}
@media (max-width: 760px) {
    .app-shell { display: block; }
    .sidebar { position: static; display: block; min-height: auto; padding: .85rem 1rem; }
    .sidebar .brand { padding: 0; }
    .nav-label { margin: .65rem 0 .2rem; }
    .main-nav { display: flex; flex-wrap: wrap; gap: .25rem; }
    .nav-link, .main-nav a { min-height: 38px; padding: .4rem .68rem; font-size: .85rem; }
    .side-account { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: .65rem; padding: .45rem 0 0; }
    .side-account button { margin: 0; }
    .topbar { min-height: 42px; }
    .auth-layout { grid-template-columns: 1fr; }
    .auth-story { padding-bottom: 1.8rem; }
    .auth-story::after { inset: 66% -20% -150% 44%; }
    .hero { grid-template-columns: minmax(0, 1fr) 26%; }
}
@media (max-width: 520px) {
    main#contenu { padding: 1rem; }
    .hero { grid-template-columns: 1fr; } .hero-art { min-height: 65px; max-height: 95px; }
    .hero-art svg { max-height: 95px; }
    .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .metric:first-child:last-of-type, .metric:first-child:nth-last-child(3) { grid-column: 1 / -1; }
    .filters { display: grid; grid-template-columns: 1fr; }
    .list li, .item-list li, .row-data { flex-wrap: wrap; }
    .detail { grid-template-columns: 1fr; gap: .15rem; } .detail dd { margin-bottom: .65rem; }
    th, td { padding: .65rem .5rem; }
}
@media print {
    .app-shell { display: block; } .sidebar, .topbar, .guest-header, .actions, .filters, .skip, button { display: none !important; }
    main#contenu { padding: 0; } .panel { break-inside: avoid; } a { color: inherit; }
}
</style>
<?php require_once __DIR__ . '/../../assets/terraq.php'; terraqHead('registre_recoltes'); ?> <!-- intégration : design commun TERRAQ -->
</head>
<body>
<?php terraqBarre('registre_recoltes'); ?> <!-- intégration : barre commune -->
<a class="skip" href="#contenu">Aller au contenu</a>
<?php if ($user): ?>
<div class="app-shell">
<aside class="sidebar">
    <a class="brand" href="<?= $h($url('accueil')) ?>"><?= $brand ?></a>
    <p class="nav-label">Espace agriculteur</p>
    <nav class="main-nav" aria-label="Navigation principale">
        <?php $links = ['accueil'=>'Vue d’ensemble','registre'=>'Registre des récoltes','categories'=>'Catégories'];
        if ($admin) $links['admin'] = 'Administration';
        foreach ($links as $target => $label): ?>
        <a class="nav-link" href="<?= $h($url($target)) ?>" <?= $activePage === $target ? 'aria-current="page"' : '' ?>><?= $h($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-account">
        <div><small>Compte TERRAQ</small><p><?= $h($user['nom']) ?></p></div>
        <form method="post" action="<?= $h($url('accueil')) ?>"><?= $hidden('deconnexion') ?><button>Se déconnecter</button></form>
    </div>
</aside>
<div class="workspace">
<header class="topbar">
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= $h($url('accueil')) ?>">Mon espace</a>
        <?php if ($page !== 'accueil'): ?><span aria-hidden="true">/</span>
            <?php if ($page === 'fiche' || ($formScreen && in_array($page, ['registre','categories'], true))): ?>
            <a href="<?= $h($url($activePage)) ?>"><?= $page === 'fiche' ? 'Mes récoltes' : $h($sectionTitle) ?></a>
            <span aria-hidden="true">/</span><?php endif; ?>
            <span aria-current="page"><?= $h($title) ?></span>
        <?php endif; ?>
    </nav>
    <small><?= $adminMode || $page === 'admin' ? 'Espace administration' : 'Espace agriculteur' ?></small>
</header>
<?php else: ?>
<div class="guest-shell">
<header class="guest-header">
    <a class="brand" href="<?= $h($url('connexion')) ?>"><?= $brand ?></a>
    <span>Espace agriculteur</span>
</header>
<?php endif; ?>
<main id="contenu" tabindex="-1">
<?php if ($message): ?><p class="flash" role="status"><?= $h($message) ?></p><?php endif; ?>
<?php if ($error): ?><p class="err" role="alert"><?= $h($error) ?></p><?php endif; ?>
<?php if ($adminMode): ?><p class="admin-note">Vous gérez le registre de <strong><?= $h($ownerName) ?></strong>. <a href="<?= $h($url('admin')) ?>">Changer de registre</a></p><?php endif; ?>

<?php if (!$user): $register = $page === 'inscription'; $action = $register ? 'inscription' : 'connexion'; ?>
<div class="auth-layout">
    <aside class="auth-story"><p class="eyebrow">Gestion des récoltes</p>
        <h2>Le carnet de votre exploitation.</h2>
        <p>Retrouvez ce qui a été récolté, sur quelle parcelle et en quelle quantité.</p>
    </aside>
    <section class="auth-card">
        <h1><?= $register ? 'Créer mon compte' : 'Se connecter' ?></h1>
        <p class="muted"><?= $register ? 'Créez votre compte agriculteur TERRAQ.' : 'Utilisez votre compte commun TERRAQ.' ?></p>
        <form method="post" action="<?= $h($url($action)) ?>">
            <?= $hidden($action) ?>
            <?php if ($register): ?><label>Nom<input name="nom" autocomplete="name" required maxlength="100" value="<?= $h($form['nom'] ?? '') ?>"></label><?php endif; ?>
            <label>Adresse e-mail<input name="email" type="email" autocomplete="<?= $register ? 'email' : 'username' ?>" required maxlength="254" value="<?= $h($form['email'] ?? '') ?>"></label>
            <label>Mot de passe<input name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required <?= $register ? 'minlength="8" aria-describedby="aide-mdp"' : '' ?>></label>
            <?php if ($register): ?><small id="aide-mdp">8 caractères minimum.</small>
            <label>Confirmer le mot de passe<input type="password" name="confirmation" required minlength="8" autocomplete="new-password"></label><?php endif; ?>
            <div class="actions"><button><?= $register ? 'Créer mon compte' : 'Se connecter' ?></button>
                <a href="<?= $h($url($register ? 'connexion' : 'inscription')) ?>"><?= $register ? 'J’ai déjà un compte' : 'Créer un compte' ?></a></div>
        </form>
    </section>
</div>
<?php else: ?>
<?php if ($page === 'accueil'): ?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow"><?= $adminMode ? 'Administration' : 'Mon exploitation' ?></p>
        <h1><?= $adminMode ? 'Registre de '.$h($ownerName) : 'Bonjour '.$h($user['nom']) ?></h1>
        <p><?= $categories ? 'Consultez vos dernières récoltes ou ajoutez la pesée du jour.' : 'Pour commencer votre registre, créez une catégorie, par exemple « Céréales ».' ?></p>
        <a class="button" href="<?= $h($url($categories ? 'registre' : 'categories', ['mode'=>'form'])) ?>"><?= $categories ? 'Ajouter une récolte' : 'Créer ma première catégorie' ?></a>
    </div><div class="hero-art" aria-hidden="true"></div>
</section>
<div class="metrics">
    <div class="metric"><span>Poids total récolté</span><strong><?= $h($kg(array_sum(array_column($recoltes,'poids')))) ?></strong></div>
    <div class="metric"><span>Récoltes enregistrées</span><strong><?= count($recoltes) ?></strong></div>
    <div class="metric"><span>Catégories</span><strong><?= count($categories) ?></strong></div>
</div>
<section class="panel">
    <div class="section-title"><h2>Dernières récoltes</h2><a href="<?= $h($url('registre')) ?>">Voir le registre</a></div>
    <?php if (!$recoltes): ?><p class="empty">Vos récoltes apparaîtront ici après la première saisie.</p>
    <?php else: ?><ul class="item-list">
        <?php foreach (array_slice($recoltes, 0, 3) as $r): ?>
        <li><div><a href="<?= $h($url('fiche',['id'=>$r['id']])) ?>"><strong><?= $h($r['culture']) ?></strong></a>
            <br><small><?= $h($r['parcelle']) ?> · <?= $h($dateFr($r['date_recolte'])) ?></small></div>
            <strong><?= $h($kg($r['poids'])) ?></strong></li>
        <?php endforeach; ?>
    </ul><?php endif; ?>
</section>

<?php elseif ($page === 'registre' && !$formScreen): ?>
<div class="page-heading"><div><h1>Registre des récoltes</h1><p>Retrouvez une récolte par culture, parcelle ou catégorie.</p></div>
    <?php if ($categories): ?><a class="button" href="<?= $h($url('registre',['mode'=>'form'])) ?>">Ajouter une récolte</a><?php endif; ?>
</div>
<section class="panel" aria-label="Liste des récoltes">
    <?php if ($recoltes): ?>
    <form class="filters" method="get" action="index.php">
        <input type="hidden" name="page" value="registre">
        <?php if ($adminMode): ?><input type="hidden" name="owner" value="<?= (int)$owner ?>"><?php endif; ?>
        <label>Recherche<input type="search" name="q" value="<?= $h($search) ?>" placeholder="Culture, parcelle…"></label>
        <label><span id="filtre-categorie">Catégorie</span><select name="categorie" aria-labelledby="filtre-categorie"><option value="">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $categoryFilter === (int)$c['id'] ? 'selected' : '' ?>><?= $h($c['nom']) ?></option><?php endforeach; ?>
        </select></label>
        <label><span id="filtre-tri">Tri</span><select name="tri" aria-labelledby="filtre-tri">
            <?php foreach (['recent'=>'Plus récentes','oldest'=>'Plus anciennes','weight'=>'Poids décroissant'] as $key=>$label): ?>
            <option value="<?= $key ?>" <?= $order === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select></label>
        <button>Appliquer</button>
    </form>
    <div class="section-title"><h2><?= count($filtered) ?> récolte<?= count($filtered) > 1 ? 's' : '' ?></h2>
        <?php if ($search !== '' || $categoryFilter || $order !== 'recent'): ?><a href="<?= $h($url('registre')) ?>">Réinitialiser les filtres</a><?php endif; ?></div>
    <?php endif; ?>
    <?php if ($filtered): ?>
    <div class="scroll" role="region" aria-label="Tableau des récoltes" tabindex="0"><table>
        <thead><tr><th scope="col">Culture</th><th scope="col">Parcelle</th><th scope="col">Catégorie</th><th scope="col">Date</th><th scope="col">Poids</th></tr></thead>
        <tbody><?php foreach ($filtered as $r): ?>
        <tr><td><a href="<?= $h($url('fiche',['id'=>$r['id']])) ?>"><strong><?= $h($r['culture']) ?></strong></a></td>
            <td><?= $h($r['parcelle']) ?></td><td><span class="tag"><?= $h($r['nom']) ?></span></td>
            <td><?= $h($dateFr($r['date_recolte'])) ?></td><td><?= $h($kg($r['poids'])) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php elseif ($recoltes): ?><p class="empty">Aucune récolte ne correspond à ces critères.</p>
    <?php elseif ($categories): ?><p class="empty">Votre registre est vide. Ajoutez votre première récolte pour suivre vos quantités.</p>
    <?php else: ?><p>Créez une catégorie pour pouvoir enregistrer votre première récolte.</p>
        <a class="button" href="<?= $h($url('categories',['mode'=>'form'])) ?>">Créer une catégorie</a>
    <?php endif; ?>
</section>

<?php elseif ($page === 'registre'): $record = $recoltes[$edit] ?? []; ?>
<div class="page-heading"><h1><?= $h($title) ?></h1></div>
<?php if (!$categories): ?><section class="panel"><p>Créez d’abord une catégorie pour classer la récolte.</p>
    <a class="button" href="<?= $h($url('categories',['mode'=>'form'])) ?>">Créer une catégorie</a></section>
<?php else: ?>
<section class="panel">
    <form method="post" action="<?= $h($url('registre', $edit ? ['edit'=>$edit] : ['mode'=>'form'])) ?>">
        <?= $hidden('saveHarvest', (int)($record['id'] ?? 0)) ?>
        <fieldset><legend>Culture et parcelle</legend><div class="grid">
            <label>Culture<input name="culture" maxlength="100" required value="<?= $h($value('saveHarvest','culture',$record['culture'] ?? '')) ?>" placeholder="Ex. Blé dur"></label>
            <label>Parcelle<input name="parcelle" maxlength="100" required value="<?= $h($value('saveHarvest','parcelle',$record['parcelle'] ?? '')) ?>" placeholder="Ex. Champ nord"></label>
            <label><span id="libelle-categorie">Catégorie</span><select name="categorie_id" aria-labelledby="libelle-categorie" required><option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$value('saveHarvest','categorie_id',$record['categorie_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= $h($c['nom']) ?></option><?php endforeach; ?>
            </select></label>
        </div></fieldset>
        <?php $today = (new DateTimeImmutable('today',new DateTimeZone('Europe/Paris')))->format('Y-m-d'); ?>
        <fieldset><legend>Mesure de la récolte</legend><div class="grid">
            <label>Date de récolte<input type="date" name="date_recolte" required min="1000-01-01" max="<?= $h($today) ?>" value="<?= $h($value('saveHarvest','date_recolte',$record['date_recolte'] ?? $today)) ?>"></label>
            <label>Quantité (kg)<input type="number" name="poids" min=".01" max="99999999.99" step=".01" required value="<?= $h(str_replace(',', '.', (string)$value('saveHarvest','poids',$record['poids'] ?? ''))) ?>"></label>
        </div>
        <label>Observations (facultatif)<textarea name="notes" maxlength="1000" rows="3"><?= $h($value('saveHarvest','notes',$record['notes'] ?? '')) ?></textarea></label>
        </fieldset>
        <div class="actions"><button>Enregistrer la récolte</button><a class="button secondary" href="<?= $h($url('registre')) ?>">Annuler</a></div>
    </form>
</section><?php endif; ?>

<?php elseif ($page === 'categories' && !$formScreen): ?>
<div class="page-heading"><div><h1>Catégories de récolte</h1><p>Regroupez vos cultures pour retrouver leurs récoltes dans le registre.</p></div>
    <a class="button" href="<?= $h($url('categories',['mode'=>'form'])) ?>">Ajouter une catégorie</a>
</div>
<?php if (!$categories): ?><p class="empty">Aucune catégorie pour le moment. Vous pouvez commencer par « Fruits », « Légumes » ou « Céréales ».</p>
<?php else: $categoryCounts = array_count_values(array_column($recoltes, 'categorie_id')); ?>
<div class="category-grid">
    <?php foreach ($categories as $c): $catId = (int)$c['id']; $count = $categoryCounts[$catId] ?? 0; ?>
    <section class="cat-card"><h2><?= $h($c['nom']) ?></h2><p class="muted"><?= $count ?> récolte<?= $count > 1 ? 's' : '' ?></p>
        <?php if ($count): ?><a href="<?= $h($url('registre',['categorie'=>$catId])) ?>">Voir les récoltes</a><?php endif; ?>
        <div class="actions"><a class="button secondary" href="<?= $h($url('categories',['edit'=>$catId])) ?>">Modifier</a>
            <?php if (!$count): ?>
            <form method="post" action="<?= $h($url('categories')) ?>" onsubmit="return confirm('Supprimer cette catégorie vide ?')"><?= $hidden('deleteCategory',$catId) ?><button class="danger">Supprimer</button></form>
            <?php endif; ?>
        </div>
    </section><?php endforeach; ?>
</div><?php endif; ?>

<?php elseif ($page === 'categories'): $cat = $categories[$edit] ?? []; ?>
<div class="page-heading"><h1><?= $h($title) ?></h1></div>
<section class="panel">
    <form method="post" action="<?= $h($url('categories',$edit ? ['edit'=>$edit] : ['mode'=>'form'])) ?>">
        <?= $hidden('saveCategory',(int)($cat['id'] ?? 0)) ?>
        <label>Nom de la catégorie<input name="nom" maxlength="60" required placeholder="Ex. Céréales" value="<?= $h($value('saveCategory','nom',$cat['nom'] ?? '')) ?>"></label>
        <div class="actions"><button>Enregistrer la catégorie</button><a class="button secondary" href="<?= $h($url('categories')) ?>">Annuler</a></div>
    </form>
</section>

<?php elseif ($page === 'fiche' && $current): ?>
<div class="page-heading"><div><p class="eyebrow">Fiche de récolte</p><h1><?= $h($current['culture']) ?></h1></div>
    <a class="button" href="<?= $h($url('registre',['edit'=>$id])) ?>">Modifier la récolte</a></div>
<section class="panel"><span class="tag"><?= $h($current['nom']) ?></span>
    <dl class="detail">
        <dt>Quantité récoltée</dt><dd><?= $h($kg($current['poids'])) ?></dd>
        <dt>Parcelle</dt><dd><?= $h($current['parcelle']) ?></dd>
        <dt>Date de récolte</dt><dd><?= $h($dateFr($current['date_recolte'])) ?></dd>
        <dt>Observations</dt><dd><?= nl2br($h($current['notes'] !== '' ? $current['notes'] : 'Aucune observation.')) ?></dd>
    </dl>
    <div class="actions"><a class="button secondary" href="<?= $h($url('registre')) ?>">Retour au registre</a>
        <form method="post" action="<?= $h($url('registre')) ?>" onsubmit="return confirm('Supprimer cette récolte ?')"><?= $hidden('deleteHarvest',$id) ?><button class="danger">Supprimer</button></form>
    </div>
</section>

<?php elseif ($page === 'admin' && $admin): ?>
<div class="page-heading"><div><h1>Administration des registres</h1><p>Choisissez l’agriculteur dont vous souhaitez gérer les récoltes.</p></div></div>
<section class="panel"><h2>Agriculteurs</h2>
    <?php if (!$owners): ?><p class="empty">Aucun compte agriculteur disponible.</p>
    <?php else: ?><ul class="list"><?php foreach ($owners as $person): ?>
        <li><div><strong><?= $h($person['nom']) ?></strong><br><small>Compte n° <?= (int)$person['id'] ?></small></div>
            <a class="button secondary" href="<?= $h($url('registre',['owner'=>$person['id']])) ?>">Gérer le registre</a></li>
    <?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>
</main>
<?php if ($user): ?></div><?php endif; ?>
</div>
</body>
</html>
