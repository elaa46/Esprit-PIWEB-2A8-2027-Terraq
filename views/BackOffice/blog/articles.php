<?php
// BackOffice : CRUD des types et de TOUS les articles (blog-admin.js remplit les listes avec l'API)
$titrePage = 'Articles et types'; $pageActive = 'articles'; $css = 'blog.css'; $script = 'blog-admin.js';
require __DIR__ . '/includes/entete.php';
?>
<main class="editor-layout">
<p id="blog-message" class="notice" role="status" hidden></p>
<section id="blog-admin" class="panel blog-panel"><span class="section-kicker">ADMINISTRATION</span><h1>Back-office du Blog</h1><p>En tant qu'administrateur, vous pouvez modifier et supprimer toutes les publications et gérer les types.</p>
<form id="blog-type-form" class="blog-editor-form"><h3>Gestion des types</h3><input type="hidden" name="id"><label>Nom de la catégorie<input name="nom" minlength="2" maxlength="80" required></label><label>Description<input name="description" maxlength="255"></label>
<div class="blog-actions"><button class="action-primary" type="submit">Enregistrer la catégorie</button><button class="action-secondary" type="reset">Annuler</button></div></form>
<h3 class="subsection-title">Catégories</h3><div id="blog-admin-types"></div>
</section>
<section id="blog-editor" class="panel blog-panel"><h2>Ajouter ou modifier un article</h2>
<form id="blog-article-form" class="blog-editor-form">
 <input type="hidden" name="id"><input type="hidden" name="image_url"><input type="hidden" name="video_url">
 <label>Nom de l'article<input name="titre" minlength="5" maxlength="160" placeholder="Ex. Mes conseils pour économiser l'eau" required></label>
 <label>Catégorie<select name="type_id" required></select></label>
 <label>Contenu<textarea name="contenu" minlength="20" maxlength="20000" rows="7" placeholder="Rédigez votre article..." required></textarea></label>
 <div class="blog-media-fields"><label>Ajouter une image <span class="field-hint">JPG, PNG, WebP — 5 Mo max</span><input id="blog-image-file" type="file" accept="image/jpeg,image/png,image/webp"></label>
 <label>Ajouter une vidéo <span class="field-hint">MP4, WebM — 25 Mo max</span><input id="blog-video-file" type="file" accept="video/mp4,video/webm"></label></div>
 <div id="blog-media-preview" aria-live="polite"></div>
 <label class="blog-checkbox"><input name="publie" type="checkbox" checked> Publier maintenant (décochez pour un brouillon)</label>
 <div class="blog-actions"><button class="action-primary" id="blog-save" type="submit">Enregistrer l'article <span aria-hidden="true">↗</span></button><button class="action-secondary" type="reset">Réinitialiser</button></div>
</form>
<h3 class="subsection-title">Tous les articles</h3><div id="blog-admin-articles"></div>
</section>
</main>
</body></html>
