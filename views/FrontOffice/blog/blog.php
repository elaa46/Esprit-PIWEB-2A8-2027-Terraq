<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Blog et communauté agricole TERRAQ : partager des conseils, aimer et commenter.">
<title>TERRAQ — Le Blog agricole</title>
<link rel="stylesheet" href="<?= e(ASSETS_URL) ?>css/blog.css">
<?php terraqHead('blog'); ?> <!-- intégration : polices + design commun TERRAQ -->
<script src="<?= e(ASSETS_URL) ?>js/blog-commun.js" defer></script><script src="<?= e(ASSETS_URL) ?>js/blog-social.js" defer></script><script src="<?= e(ASSETS_URL) ?>js/blog.js" defer></script></head>
<body>
<?php terraqBarre('blog'); ?> <!-- intégration : barre commune vers tous les modules -->
<header class="blog-header"><div class="header-inner">
  <a href="index.php?page=espace" class="terraq-marque"><span class="terraq-marque__t" aria-hidden="true">T</span><span>Blog</span></a> <!-- marque commune TERRAQ (même « T » dans tous les modules) -->
  <nav aria-label="Menu principal"><a href="index.php?page=espace">Accueil</a><a class="current" href="index.php">Le Blog</a><a href="index.php?page=espace#exploitations">Exploitations</a><a href="index.php?page=espace#compte">Mon profil</a><a href="<?= e(BO_URL) ?>" id="lien-backoffice" hidden>BackOffice</a></nav>
  <a href="index.php?page=espace#compte" class="header-cta">Mon espace <span aria-hidden="true">↗</span></a>
</div></header>
<main>
<section class="blog-hero"><div class="hero-inner">
  <span class="eyebrow"><span class="eyebrow-dot"></span> LA COMMUNAUTÉ TERRAQ</span>
  <h1>Ensemble, cultivons <em>demain.</em></h1>
  <p>Des idées qui germent, des expériences qui se partagent. Découvrez les conseils et récits de notre communauté agricole.</p>
  <a href="#articles" class="hero-link">Explorer les articles <span aria-hidden="true">↗</span></a>
  <div class="hero-decoration" aria-hidden="true"><span>✳</span><span>✳</span><span>✳</span></div>
</div></section>
<div class="blog-layout">
<section class="blog-main" id="articles">
  <div class="section-head"><div><span class="section-kicker">DÉCOUVREZ</span><h2>À la une <span class="accent">.</span></h2></div><span id="article-count" class="results-count"></span></div>
  <div class="blog-filter-bar">
    <label class="search-field"><span class="sr-only">Rechercher un titre ou un auteur</span><span class="search-symbol" aria-hidden="true">⌕</span><input id="blog-search" type="search" maxlength="100" placeholder="Rechercher un article ou un auteur..."></label>
    <label class="type-field"><span class="sr-only">Type d'article</span><select id="blog-filter"><option value="">Toutes les catégories</option></select></label>
  </div>
  <p id="blog-message" class="notice" role="status" hidden></p>
  <div id="blog-posts" class="blog-grid" aria-live="polite"></div>
</section>
<aside class="blog-sidebar">
  <section class="side-card"><div class="side-icon">✳</div><span class="side-eyebrow">BIENVENUE</span><h3>La terre nous rapproche.</h3><p>Rejoignez les agriculteurs qui partagent leurs découvertes et bonnes pratiques.</p><a href="#blog-editor" class="side-link" id="sidebar-write">Écrire un article ↗</a></section>
  <section class="side-card side-plain"><h3>Les thématiques</h3><div id="blog-side-types" class="side-categories"></div></section>
</aside>
</div>
<div class="editor-layout">
<section id="blog-guest" class="panel blog-panel" hidden><h2>Partagez vos idées</h2><p>Connectez-vous avec un compte agriculteur pour publier vos propres articles.</p><a href="index.php?page=espace#compte" class="action-primary">Se connecter</a></section>
<section id="blog-editor" class="panel blog-panel" hidden><div class="section-head"><div><span class="section-kicker">VOTRE ESPACE</span><h2>Écrire un article <span class="accent">.</span></h2></div></div>
<p>Racontez votre expérience avec un titre, un texte, une image et/ou une vidéo.</p>
<form id="blog-article-form" class="blog-editor-form">
 <input type="hidden" name="id"><input type="hidden" name="image_url"><input type="hidden" name="video_url">
 <label>Nom de l'article<input name="titre" minlength="5" maxlength="160" placeholder="Ex. Mes conseils pour économiser l'eau" required></label>
 <label>Catégorie<select name="type_id" required></select></label>
 <label>Contenu<textarea name="contenu" minlength="20" maxlength="20000" rows="7" placeholder="Rédigez votre article..." required></textarea></label>
 <div class="blog-media-fields"><label>Ajouter une image <span class="field-hint">JPG, PNG, WebP — 5 Mo max</span><input id="blog-image-file" type="file" accept="image/jpeg,image/png,image/webp"></label>
 <label>Ajouter une vidéo <span class="field-hint">MP4, WebM — 25 Mo max</span><input id="blog-video-file" type="file" accept="video/mp4,video/webm"></label></div>
 <div id="blog-media-preview" aria-live="polite"></div>
 <label class="blog-checkbox"><input name="publie" type="checkbox" checked> Publier maintenant (décochez pour un brouillon)</label>
 <div class="blog-actions"><button class="action-primary" id="blog-save" type="submit">Publier mon article <span aria-hidden="true">↗</span></button><button class="action-secondary" type="reset">Réinitialiser</button></div>
</form>
<h3 class="subsection-title">Mes articles et brouillons</h3><div id="blog-my-articles"></div>
</section>
</div>
</main>
<footer class="blog-footer"><div><strong>TERRAQ<span class="accent">.</span></strong><p>Cultiver intelligemment. Préserver durablement.</p></div><span>© 2026 TERRAQ · Communauté agricole</span></footer>
</body></html>