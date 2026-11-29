// =========================================================
// TERRAQ - Gestion des utilisateurs : interactions du FrontOffice
// =========================================================

// ---- Spinner : caché quand la page est chargée ----
window.addEventListener("load", function () {   // quand toute la page est chargée
    const spinner = document.getElementById("spinner");   // on récupère l'élément par son id
    if (spinner) setTimeout(function () { spinner.classList.remove("show"); }, 150);   // après un petit délai
});

document.addEventListener("DOMContentLoaded", function () {   // quand le HTML est prêt

    // ---- Navbar : ombre au scroll + bouton retour en haut ----
    const navbar = document.getElementById("navbar");   // on récupère l'élément par son id
    const backToTop = document.getElementById("backToTop");   // on récupère l'élément par son id
    window.addEventListener("scroll", function () {   // à chaque défilement
        navbar.classList.toggle("scrolled", window.scrollY > 10);   // ajoute ou retire la classe CSS
        if (backToTop) backToTop.classList.toggle("visible", window.scrollY > 400);   // ajoute ou retire la classe CSS
    });
    if (backToTop) {
        backToTop.addEventListener("click", function (e) {   // au clic
            e.preventDefault();   // on bloque le comportement normal
            window.scrollTo({ top: 0, behavior: "smooth" });   // défilement animé
        });
    }

    // ---- Menu mobile ----
    const menuBtn = document.getElementById("menuBtn");   // on récupère l'élément par son id
    const navLinks = document.getElementById("navLinks");   // on récupère l'élément par son id
    if (menuBtn) {
        menuBtn.addEventListener("click", function () {   // au clic
            const ouvert = navLinks.classList.toggle("open");   // ajoute ou retire la classe CSS
            menuBtn.setAttribute("aria-expanded", ouvert);   // info pour les lecteurs d'écran
        });
    }

    // ---- Apparition des éléments au scroll ----
    const observer = new IntersectionObserver(function (entries) {   // surveille l'apparition des éléments à l'écran
        entries.forEach(function (entry) {   // pour chaque élément
            if (entry.isIntersecting) {
                entry.target.classList.add("revealed");   // ajoute une classe CSS (lance l'effet)
                observer.unobserve(entry.target);   // on arrête de le surveiller
            }
        });
    }, { threshold: 0.12 });
    document.querySelectorAll(".reveal").forEach(function (el) { observer.observe(el); });   // on surveille cet élément

    // ---- Messages (toast) qui disparaissent seuls ----
    document.querySelectorAll(".toast[data-auto-hide]").forEach(function (t) {   // tous les éléments correspondants
        setTimeout(function () { t.classList.remove("show"); }, 4000);   // après un petit délai
    });

    // ---- Compteurs animés (accueil) ----
    document.querySelectorAll("[data-count]").forEach(function (el) {   // tous les éléments correspondants
        const fin = parseInt(el.dataset.count, 10);   // texte -> nombre entier
        let actuel = 0;
        const pas = Math.max(1, Math.ceil(fin / 40));
        const timer = setInterval(function () {   // répété à intervalle régulier
            actuel = Math.min(fin, actuel + pas);
            el.textContent = actuel;   // texte simple (pas de HTML injecté)
            if (actuel >= fin) clearInterval(timer);   // on arrête la répétition
        }, 30);
    });

    // ---- Choix du type de compte (inscription) : la carte choisie est mise en avant ----
    document.querySelectorAll(".type-card input").forEach(function (radio) {   // tous les éléments correspondants
        radio.addEventListener("change", function () {   // quand la valeur change
            const note = document.getElementById("noteAgriculteur");   // on récupère l'élément par son id
            if (note) note.hidden = radio.value !== "AGRICULTEUR";
        });
    });

    // ---- Copier le lien de réinitialisation (démo) ----
    const copier = document.getElementById("copierLien");   // on récupère l'élément par son id
    if (copier) {
        copier.addEventListener("click", function () {   // au clic
            const lien = document.getElementById("lienReset");   // on récupère l'élément par son id
            navigator.clipboard.writeText(lien.href).then(function () {
                copier.textContent = "Lien copié";   // texte simple (pas de HTML injecté)
            }).catch(function () {
                copier.textContent = "Copiez le lien ci-dessus";   // texte simple (pas de HTML injecté)
            });
        });
    }
});
