<section class="landing-hero" aria-labelledby="landing-title">
  <div class="landing-intro">
    <p class="landing-greeting">Bienvenue, <?= e(Auth::user()['nom'] ?? '') ?></p>
    <h1 id="landing-title">Cultivons une agriculture plus durable.</h1>
    <p class="landing-summary">Planifiez vos pratiques agricoles, gérez vos exploitations et identifiez les actions prioritaires selon les besoins de vos cultures.</p>
    <div class="landing-actions">
      <a href="<?= e(url('front', 'exploitation')) ?>" class="landing-button landing-button-primary">Explorer les exploitations</a>
      <a href="<?= e(url('front', 'pratique')) ?>" class="landing-button landing-button-ghost">Voir les pratiques</a>
    </div>
  </div>
  <figure class="landing-hero-visual">
    <img src="<?= e(asset('img/accueil.jpg')) ?>" alt="Agriculteur travaillant dans une oliveraie méditerranéenne au coucher du soleil" width="1200" height="600" fetchpriority="high">
  </figure>
</section>

<section class="landing-features" aria-labelledby="landing-features-title">
  <div class="landing-section-heading">
    <h2 id="landing-features-title">Des outils pour agir au quotidien</h2>
    <p>De l'évaluation des besoins à la planification des pratiques, chaque décision contribue à une meilleure gestion de l'exploitation.</p>
  </div>
  <div class="landing-feature-grid">
    <a class="landing-feature-card" href="<?= e(url('front', 'pratique')) ?>">
      <div class="landing-feature-photo">
        <img src="<?= e(asset('img/pratiques.jpg')) ?>" alt="Agriculteur plantant de jeunes pousses dans un sol fertile" width="1200" height="800" loading="lazy">
      </div>
      <div class="landing-feature-content">
        <h3>Pratiques agricoles durables</h3>
        <p>Suivez et planifiez vos actions pour l'eau, le sol, la biodiversité et l'énergie.</p>
        <span class="landing-feature-link">Découvrir les pratiques <span aria-hidden="true">→</span></span>
      </div>
    </a>
    <a class="landing-feature-card landing-feature-recommendations" href="<?= e(url('front', 'exploitation')) ?>">
      <div class="landing-feature-photo">
        <img src="<?= e(asset('img/recommandations.jpg')) ?>" alt="Agriculteur évaluant la croissance des plants dans son champ" width="1200" height="800" loading="lazy">
      </div>
      <div class="landing-feature-content">
        <h3>Recommandations intelligentes</h3>
        <p>Évaluez les besoins d'une exploitation et obtenez des suggestions adaptées à ses cultures et à sa superficie.</p>
        <span class="landing-feature-link">Choisir une exploitation <span aria-hidden="true">→</span></span>
      </div>
    </a>
  </div>
</section>
