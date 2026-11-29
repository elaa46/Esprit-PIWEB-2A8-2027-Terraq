// =========================================================
// main.js : interactions du FrontOffice de la boutique
// (menu, animations, panier en AJAX, confirmations)
// =========================================================

document.addEventListener("DOMContentLoaded", function () {                     // on attend que le HTML soit prêt

    // ---- Navbar : ombre au défilement + menu mobile ----
    const navbar = document.getElementById("navbar");                           // barre du haut
    const menuBtn = document.getElementById("menuBtn");                         // bouton "hamburger"
    const navLinks = document.getElementById("navLinks");                       // liste des liens

    window.addEventListener("scroll", function () {
        if (navbar) navbar.classList.toggle("scrolled", window.scrollY > 10);   // ombre dès qu'on descend
    });

    if (menuBtn && navLinks) {
        menuBtn.addEventListener("click", function () {
            const ouvert = navLinks.classList.toggle("open");                   // ouvre / ferme le menu
            menuBtn.setAttribute("aria-expanded", ouvert);                      // info lecteurs d'écran
        });
    }

    // ---- Apparition des éléments au défilement ----
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {                                         // l'élément arrive à l'écran
                entry.target.classList.add("revealed");                         // la classe lance l'animation CSS
                observer.unobserve(entry.target);                               // une fois suffit
            }
        });
    }, { threshold: 0.12 });                                                    // 12 % visible

    document.querySelectorAll(".reveal, .bar-track").forEach(function (el) {
        observer.observe(el);                                                   // cartes et barres de progression
    });

    // ---- Messages (toast) qui disparaissent seuls ----
    document.querySelectorAll(".toast[data-auto-hide]").forEach(function (t) {
        setTimeout(function () { t.classList.remove("show"); }, 3500);          // après 3,5 s
    });

    // ---- Sélecteur de quantité (+ / -) ----
    document.querySelectorAll(".qty").forEach(function (box) {
        const input = box.querySelector("input");                               // le champ nombre
        const max = parseInt(input.max || "999", 10);                           // maximum (= stock)
        const min = parseInt(input.min || "1", 10);                             // minimum

        box.querySelectorAll("button[data-step]").forEach(function (btn) {      // boutons + et -
            btn.addEventListener("click", function () {
                let val = parseInt(input.value || "1", 10) + parseInt(btn.dataset.step, 10); // +1 ou -1
                val = Math.max(min, Math.min(max, val));                        // on reste entre min et max
                input.value = val;                                              // on affiche
                if (box.dataset.autosubmit !== undefined) {                     // dans le panier...
                    box.closest("form").submit();                               // ...on enregistre tout de suite
                }
            });
        });

        if (box.dataset.autosubmit !== undefined) {
            input.addEventListener("change", function () { box.closest("form").submit(); }); // saisie au clavier
        }
    });

    // ---- Ajout au panier en AJAX (sans recharger la page) ----
    document.querySelectorAll("form.ajax-cart").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            e.preventDefault();                                                 // on n'envoie pas le formulaire classique
            const btn = form.querySelector("button[type=submit]");
            btn.classList.add("loading");                                       // effet "chargement"

            fetch(form.action, {                                                // envoi en arrière-plan
                method: "POST",
                body: new FormData(form),                                       // contient aussi le jeton CSRF caché
                headers: { "X-Requested-With": "fetch" }                        // le serveur répond alors en JSON
            })
                .then(function (r) { return r.json(); })                        // on lit la réponse JSON
                .then(function (data) {
                    btn.classList.remove("loading");
                    afficherToast(data.message, data.ok ? "success" : "error"); // message vert ou rouge
                    if (data.ok) {
                        animerVersPanier(btn);                                  // petit point qui vole vers le panier
                        majCompteur(data.count);                                // nouvelle pastille
                        btn.classList.add("added");                             // bouton qui "rebondit"
                        setTimeout(function () { btn.classList.remove("added"); }, 900);
                    }
                })
                .catch(function () {
                    form.submit();                                              // si le JS échoue : envoi normal
                });
        });
    });

    // ---- Suppression animée d'une ligne du panier ----
    document.querySelectorAll("form.remove-line").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            e.preventDefault();                                                 // on attend la fin de l'animation
            form.closest(".cart-item").classList.add("removing");               // la ligne glisse et disparaît
            setTimeout(function () { form.submit(); }, 300);                    // puis on envoie
        });
    });

    // ---- Confirmation avant les actions destructives ----
    document.querySelectorAll("[data-confirm]").forEach(function (el) {
        el.addEventListener("submit", function (e) {
            if (!confirm(el.dataset.confirm)) {                                 // "Annuler" ?
                e.preventDefault();                                             // on n'envoie pas
                e.stopImmediatePropagation();                                   // et on bloque les autres écouteurs
            }
        });
    });

    // ---- Bouton "chargement" sur les formulaires classiques ----
    document.querySelectorAll("form[data-loading]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (e.defaultPrevented) return;                                     // la validation a bloqué l'envoi
            const btn = form.querySelector("button[type=submit]");
            if (btn) btn.classList.add("loading");                              // évite le double clic
        });
    });

    // ---- Filtres de la boutique : envoi automatique ----
    document.querySelectorAll("[data-autosubmit-change]").forEach(function (el) {
        el.addEventListener("change", function () { el.form.submit(); });
    });

    // ---- Compteurs animés de l'accueil ----
    document.querySelectorAll("[data-count]").forEach(function (el) {
        const fin = parseInt(el.dataset.count, 10);                             // valeur finale
        let actuel = 0;
        const pas = Math.max(1, Math.ceil(fin / 40));                           // ~40 étapes
        const timer = setInterval(function () {
            actuel = Math.min(fin, actuel + pas);
            el.textContent = actuel + (el.dataset.suffix || "");                // suffixe éventuel (ex : "+")
            if (actuel >= fin) clearInterval(timer);
        }, 30);
    });
});

// ---------- fonctions utilitaires ----------

// Affiche un petit message en bas de l'écran
function afficherToast(message, type) {
    let toast = document.getElementById("jsToast");                             // déjà créé ?
    if (!toast) {
        toast = document.createElement("div");                                  // sinon on le crée
        toast.id = "jsToast";
        toast.setAttribute("role", "status");                                   // annoncé par les lecteurs d'écran
        document.body.appendChild(toast);
    }
    toast.className = "toast toast-" + type;                                    // couleur selon le type
    toast.textContent = message;                                                // texte simple (pas de HTML)
    requestAnimationFrame(function () { toast.classList.add("show"); });        // apparition animée
    clearTimeout(toast._timer);                                                 // on annule l'ancien minuteur
    toast._timer = setTimeout(function () { toast.classList.remove("show"); }, 2600);
}

// Met à jour la pastille du panier
function majCompteur(nb) {
    const badge = document.getElementById("cartCount");
    const btn = document.getElementById("cartBtn");
    if (!badge) return;
    badge.textContent = nb;                                                     // nouveau nombre
    badge.classList.toggle("hidden", nb === 0);                                 // cachée si 0
    btn.setAttribute("aria-label", "Panier, " + nb + " article(s)");
    badge.classList.remove("bump");                                             // on relance l'animation "bump"
    void badge.offsetWidth;                                                     // astuce : force le navigateur à recalculer
    badge.classList.add("bump");
}

// Petit point qui part du bouton et "vole" jusqu'à l'icône du panier
function animerVersPanier(depart) {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;  // respect de "réduire les animations"
    const cible = document.getElementById("cartBtn");
    if (!cible) return;
    const a = depart.getBoundingClientRect();                                   // position du bouton
    const b = cible.getBoundingClientRect();                                    // position du panier
    const dot = document.createElement("span");
    dot.className = "fly-dot";
    dot.style.left = (a.left + a.width / 2 - 9) + "px";                         // départ au centre du bouton
    dot.style.top = (a.top + a.height / 2 - 9) + "px";
    document.body.appendChild(dot);
    requestAnimationFrame(function () {                                         // trajet animé par une transition CSS
        dot.style.transform = "translate(" + (b.left - a.left + b.width / 2 - a.width / 2) + "px," + (b.top - a.top + b.height / 2 - a.height / 2) + "px) scale(0.5)";
        dot.style.opacity = "0.4";
    });
    setTimeout(function () { dot.remove(); }, 700);                             // on retire le point à la fin
}
