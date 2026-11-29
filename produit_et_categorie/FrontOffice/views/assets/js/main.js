// =========================================================
// main.js : animations et interactions du FrontOffice (catalogue)
// =========================================================

// ---- Spinner : on le cache quand toute la page est chargée ----
window.addEventListener("load", function () {
    const spinner = document.getElementById("spinner");                         // l'écran de chargement
    if (spinner) {                                                              // s'il existe sur la page
        setTimeout(function () { spinner.classList.remove("show"); }, 150);    // on le fait disparaître (fondu CSS)
    }
});

// Tout le reste attend que le HTML soit prêt
document.addEventListener("DOMContentLoaded", function () {

    // ---- Navbar : ombre au défilement + bouton retour en haut ----
    const navbar = document.getElementById("navbar");                           // la barre du haut
    const backToTop = document.getElementById("backToTop");                     // le bouton flèche

    window.addEventListener("scroll", function () {                             // à chaque défilement
        if (navbar) navbar.classList.toggle("scrolled", window.scrollY > 10);   // ombre dès qu'on descend un peu
        if (backToTop) backToTop.classList.toggle("visible", window.scrollY > 400); // bouton visible après 400 px
    });

    if (backToTop) {
        backToTop.addEventListener("click", function (e) {                      // clic sur la flèche
            e.preventDefault();                                                 // on empêche le saut brutal du lien "#"
            window.scrollTo({ top: 0, behavior: "smooth" });                    // remontée en douceur
        });
    }

    // ---- Menu mobile (bouton "hamburger") ----
    const menuBtn = document.getElementById("menuBtn");                         // le bouton
    const navLinks = document.getElementById("navLinks");                       // la liste des liens
    if (menuBtn && navLinks) {
        menuBtn.addEventListener("click", function () {
            const ouvert = navLinks.classList.toggle("open");                   // ouvre / ferme le menu
            menuBtn.setAttribute("aria-expanded", ouvert);                      // info pour les lecteurs d'écran
        });
    }

    // ---- Apparition des éléments au défilement (.reveal) ----
    const observer = new IntersectionObserver(function (entries) {              // surveille l'entrée des éléments dans l'écran
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {                                         // l'élément devient visible
                entry.target.classList.add("revealed");                         // la classe CSS lance l'animation
                observer.unobserve(entry.target);                               // une seule fois suffit
            }
        });
    }, { threshold: 0.12 });                                                    // 12 % visible = on déclenche

    document.querySelectorAll(".reveal").forEach(function (el) {
        observer.observe(el);                                                   // on surveille chaque élément .reveal
    });

    // ---- Messages (toast) qui disparaissent tout seuls ----
    document.querySelectorAll(".toast[data-auto-hide]").forEach(function (t) {
        setTimeout(function () { t.classList.remove("show"); }, 3500);          // après 3,5 secondes
    });

    // ---- Filtres du catalogue : envoi automatique quand on change un choix ----
    document.querySelectorAll("[data-autosubmit-change]").forEach(function (el) {
        el.addEventListener("change", function () { el.form.submit(); });      // pas besoin de cliquer sur "Filtrer"
    });

    // ---- Compteurs animés de l'accueil (0 -> valeur finale) ----
    document.querySelectorAll("[data-count]").forEach(function (el) {
        const fin = parseInt(el.dataset.count, 10);                             // valeur finale (écrite par PHP)
        let actuel = 0;                                                         // on part de 0
        const pas = Math.max(1, Math.ceil(fin / 40));                           // environ 40 étapes
        const timer = setInterval(function () {
            actuel = Math.min(fin, actuel + pas);                               // on avance sans dépasser
            el.textContent = actuel;                                            // on affiche
            if (actuel >= fin) clearInterval(timer);                            // arrivé : on arrête
        }, 30);                                                                 // toutes les 30 ms
    });
});
