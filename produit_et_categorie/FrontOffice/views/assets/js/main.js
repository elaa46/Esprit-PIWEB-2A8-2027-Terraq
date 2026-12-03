// =========================================================
// TERRAQ - Produits & Catégories : interactions du FrontOffice
// =========================================================

// ---- Spinner : on le cache quand la page est chargée ----
window.addEventListener("load", function () {
    const spinner = document.getElementById("spinner");
    if (spinner) {
        setTimeout(function () { spinner.classList.remove("show"); }, 150);
    }
});

document.addEventListener("DOMContentLoaded", function () {

    // ---- Navbar : ombre au scroll + bouton retour en haut ----
    const navbar = document.getElementById("navbar");
    const backToTop = document.getElementById("backToTop");

    window.addEventListener("scroll", function () {
        navbar.classList.toggle("scrolled", window.scrollY > 10);
        if (backToTop) {
            backToTop.classList.toggle("visible", window.scrollY > 400);
        }
    });

    if (backToTop) {
        backToTop.addEventListener("click", function (e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: "smooth" });
        });
    }

    // ---- Menu mobile ----
    const menuBtn = document.getElementById("menuBtn");
    const navLinks = document.getElementById("navLinks");
    if (menuBtn) {
        menuBtn.addEventListener("click", function () {
            const ouvert = navLinks.classList.toggle("open");
            menuBtn.setAttribute("aria-expanded", ouvert);
        });
    }

    // ---- Apparition des éléments au scroll ----
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add("revealed");
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    document.querySelectorAll(".reveal").forEach(function (el) {
        observer.observe(el);
    });

    // ---- Messages (toast) qui disparaissent seuls ----
    document.querySelectorAll(".toast[data-auto-hide]").forEach(function (t) {
        setTimeout(function () { t.classList.remove("show"); }, 3500);
    });

    // ---- Filtres du catalogue : envoi automatique quand on change un choix ----
    document.querySelectorAll("[data-autosubmit-change]").forEach(function (el) {
        el.addEventListener("change", function () { el.form.submit(); });
    });

    // ---- Compteurs animés (accueil) ----
    document.querySelectorAll("[data-count]").forEach(function (el) {
        const fin = parseInt(el.dataset.count, 10);
        let actuel = 0;
        const pas = Math.max(1, Math.ceil(fin / 40));
        const timer = setInterval(function () {
            actuel = Math.min(fin, actuel + pas);
            el.textContent = actuel;
            if (actuel >= fin) clearInterval(timer);
        }, 30);
    });
});
