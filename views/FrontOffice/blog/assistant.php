<!doctype html><html lang       = "fr">
<head><meta charset             = "utf-8">
<meta name                      = "viewport" content="width=device-width,initial-scale=1">
<title>TERRAQ — Assistant IA agricole</title>
<link rel                       = "preconnect" href="https://fonts.googleapis.com">
<link rel                       = "preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href                      = "https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel                       = "stylesheet" href="<?= e(ASSETS_URL) ?>css/style.css">
<?php terraqHead('blog'); ?> <!-- intégration : polices + design commun TERRAQ --></head><body><div class="app"><aside class="sidebar"><a class="terraq-marque" href="#accueil">
    <span class="terraq-marque__t" aria-hidden="true">T</span><span>Blog <small>· Assistant IA</small></span></a> <!-- marque commune TERRAQ -->
    <div class                  = "side-label">ESPACE DE TRAVAIL</div><nav><a class="nav-link active" href="#accueil" data-page="accueil">◈
        <span>Vue d'ensemble</span></a>
        <a class                = "nav-link" href="#assistant" data-page="assistant">✧
        <span>Assistant IA</span>
        <span class             = "nav-pill">NEW</span></a>
        <a class                = "nav-link" href="#historique" data-page="historique">◷
            <span>Historique</span></a>
        <a class="nav-link" href="index.php?page=espace#tableau"><span>Tableau de bord TERRAQ</span></a>
        <a class="nav-link" href="index.php?page=espace#compte"><span>Mon compte</span></a></nav>
    <div class                  = "side-label second">EXPLORER</div>
    <div class                  = "side-tip">
    <div class                  = "tip-icon">✦</div>
    <strong>Votre copilote agricole</strong>
    <p>Des conseils adaptés à vos cultures, votre sol et votre consommation d’eau.</p>
    <button id                  = "side-start">Démarrer une analyse ↗</button></div>
    <div class                  = "sidebar-bottom"><span class="avatar">TA</span>
        <div>
            <strong>Utilisateur TERRAQ</strong>
            <small>Espace de démonstration</small></div>
            <span>⋯</span></div></aside><main class="main">
<header class                   = "topbar">
    <div class                  = "crumb">Plateforme TERRAQ <span>/</span> <strong id="breadcrumb">Vue d'ensemble</strong></div>
    <div class                  = "top-actions"><span class="online"><i></i> Démonstration active</span>
        <span class             = "circle">✳</span></div></header>
<div class                      = "content">
    <section id                 = "accueil" class="page active"><div class="eyebrow">✦ INTELLIGENCE AGRICOLE · TERRAQ AI</div>
        <div class              = "hero"><div class="hero-copy">
            <span class         = "hero-badge">✧ VOTRE NOUVEL ASSISTANT AGRICOLE</span>
            <h1>Une agriculture plus <em>intelligente.</em><br>Un avenir plus <em>durable.</em></h1>
            <p>Transformez les données de vos parcelles en conseils clairs et utiles. Votre assistant agricole vous accompagne dans chaque décision.</p>
            <div class          = "hero-actions">
                <button class   = "primary" id="hero-start">Discuter avec l'IA <span>↗</span></button>
                <button class   = "secondary" id="hero-how">Découvrir comment ça marche ↓</button></div>
            <div class          = "hero-foot"><span>✳ Analyse contextualisée</span>
                <span>◉ Conseils responsables</span></div></div>
                <div class      = "hero-art"><div class="orbit orbit-one"></div>
                <div class      = "orbit orbit-two"></div><div class="orb-core">✳
                    <span>TERRAQ<br><b>INTELLIGENCE</b></span></div>
                    <div class  = "floating f-one">🌱
                        <span>
                            <strong>Sol & cultures</strong>
                            <small>Analyse adaptée</small></span></div>
                    <div class  = "floating f-two">💧
                        <span>
                            <strong>Irrigation</strong>
                            <small>Gestion raisonnée</small></span></div>
                    <div class  = "floating f-three">✦
                        <span>
                            <strong>Recommandations</strong>
                            <small>Pour vos parcelles</small></span></div>
                    <div class  = "art-caption">CULTIVER AVEC PRÉCISION, PRÉSERVER AVEC VISION.

                    </div></div></div>
    <div class                  = "section-heading" id="fonctionnement">
        <div>
            <span class         = "eyebrow">DES DONNÉES AUX DÉCISIONS</span>
            <h2>Comment TERRAQ vous accompagne</h2></div>
        <span class             = "section-note">01 — 03 / VOTRE PARCOURS</span></div>
    <div class                  = "feature-grid"><article class="feature">
        <span class             = "feature-number">01 / COMPRENDRE</span><div class="feature-icon">▦</div><h3>Décrivez votre parcelle</h3><p>Indiquez votre culture, votre type de sol et vos données d'irrigation.</p><span class="feature-arrow">↗</span></article><article class="feature"><span class="feature-number">02 / ANALYSER</span><div class="feature-icon">✳</div><h3>Analyse intelligente</h3><p>L'assistant examine les informations fournies pour identifier les points d'attention.</p><span class="feature-arrow">↗</span></article><article class="feature"><span class="feature-number">03 / AGIR</span><div class="feature-icon">↗</div><h3>Décidez avec confiance</h3><p>Recevez des recommandations expliquées et des pratiques plus durables.</p><span class="feature-arrow">↗</span></article></div><div class="bottom-banner"><div><span>✦ TERRAQ AI</span><h2>Votre prochaine bonne décision commence ici.</h2><p>Posez une question sur vos cultures, votre sol ou votre irrigation.</p></div><button id="banner-start">Lancer l'assistant ↗</button></div></section><section id="assistant" class="page"><div class="page-heading"><div><div class="eyebrow">✦ TERRAQ / ASSISTANT IA</div><h1>Votre copilote <em>agricole.</em></h1><p>Décrivez votre exploitation et échangez avec votre assistant.</p></div><span class="demo-tag" id="ai-status" role="status">◌ Vérification de la connexion…</span></div><div class="workspace"><div class="chat-panel"><div class="chat-header"><div class="assistant-avatar">✳</div><div><strong>TERRAQ Intelligence</strong><small>Assistant agricole · IA ou bibliothèque locale</small></div><button id="clear-chat" title="Nouvelle conversation">↻ Nouvelle discussion</button></div><div class="messages" id="messages" role="log" aria-live="polite"><div class="message bot"><span class="msg-avatar">✳</span><div class="bubble"><strong>Bonjour ! Bienvenue sur TERRAQ 🌱</strong><p>Je peux vous guider sur l'irrigation, les sols et les pratiques agricoles durables. Renseignez votre parcelle à droite puis posez-moi une question.</p></div></div></div><div class="suggestions"><button data-question="Comment économiser l'eau d'irrigation ?">💧 Économiser l'eau</button><button data-question="Comment améliorer la santé de mon sol ?">🌱 Santé du sol</button><button data-question="Quelles pratiques agricoles durables adopter ?">🍃 Pratiques durables</button></div><form id="chat-form" class="chat-form"><input id="question" placeholder="Posez votre question agricole..." autocomplete="off" maxlength="3000" required><button type="submit" aria-label="Envoyer">➤</button></form><div class="disclaimer">✦ Aide à la décision uniquement — ne remplace pas l'avis d'un agronome.</div></div><aside class="context-panel"><div class="context-top"><span class="eyebrow">CONTEXTE AGRICOLE</span><h2>Ma parcelle <span>✎</span></h2><p>Ces informations personnalisent les réponses.</p></div><label>Nom de la parcelle<input id="plot" value="Parcelle A" placeholder="Ex. Parcelle A"></label><label>Culture<select id="crop"><option value="Tomates">Tomates</option><option value="Oliviers">Oliviers</option><option value="Blé">Blé</option><option value="Maïs">Maïs</option><option value="Autre">Autre</option></select></label><label>Type de sol<select id="soil"><option value="Argileux">Argileux</option><option value="Sableux">Sableux</option><option value="Limoneux">Limoneux</option><option value="Calcaire">Calcaire</option></select></label><label>Eau utilisée (m³ / mois)<input id="water" type="number" min="0" value="85"></label><label>Superficie (ha)<input id="area" type="number" min="0" step="any" placeholder="Facultatif"></label><label>Région<input id="region" maxlength="80" placeholder="Ex. Sfax"></label><button class="context-save" id="save-context">✓ Enregistrer le contexte</button><div class="context-note"><span>✧</span><p><strong>Le saviez-vous ?</strong><br>Un bon suivi de l'irrigation aide à limiter le gaspillage de l'eau.</p></div></aside></div></section><section id="historique" class="page"><div class="eyebrow">✦ VOS ÉCHANGES</div><h1>Historique des <em>conversations.</em></h1><p class="history-intro">Retrouvez vos questions sauvegardées localement sur cet appareil.</p><div id="history-list" class="history-list"></div><button class="primary" id="history-start">Nouvelle discussion ↗</button></section></div><footer>© 2026 TERRAQ — Cultiver intelligemment. Préserver durablement. <span>Conçu pour une agriculture responsable ✳</span></footer></main></div><script src="<?= e(ASSETS_URL) ?>js/script.js"></script></body></html>
