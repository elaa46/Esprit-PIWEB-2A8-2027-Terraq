// =========================================================
// TERRAQ Admin : interactions (le contrôle de saisie est dans validation.js)
// =========================================================

// ---- Preloader : retiré quand la page est chargée ----
window.addEventListener("load", function () {   // quand toute la page est chargée
    const preloader = document.getElementById("preloader");   // on récupère l'élément par son id
    if (preloader) preloader.classList.add("hide");   // ajoute une classe CSS (lance l'effet)
});

document.addEventListener("DOMContentLoaded", function () {   // quand le HTML est prêt

    // ---- Menu mobile (sidebar + voile sombre) ----
    const menuBtn = document.getElementById("menuBtn");   // on récupère l'élément par son id
    const sidebar = document.getElementById("sidebar");   // on récupère l'élément par son id
    const overlay = document.getElementById("overlay");   // on récupère l'élément par son id
    function basculerMenu(ouvrir) {
        sidebar.classList.toggle("open", ouvrir);   // ajoute ou retire la classe CSS
        overlay.classList.toggle("show", ouvrir);   // ajoute ou retire la classe CSS
        menuBtn.setAttribute("aria-expanded", ouvrir);   // info pour les lecteurs d'écran
    }
    if (menuBtn && sidebar) {
        menuBtn.addEventListener("click", function () { basculerMenu(!sidebar.classList.contains("open")); });   // au clic
        overlay.addEventListener("click", function () { basculerMenu(false); });   // au clic
    }

    // ---- Le message (toast) disparaît tout seul ----
    document.querySelectorAll(".toast").forEach(function (t) {   // tous les éléments correspondants
        setTimeout(function () { t.classList.add("hide"); }, 4000);   // après un petit délai
    });

    // ---- Confirmation avant une action importante (supprimer, bloquer) ----
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {   // tous les éléments correspondants
        form.addEventListener("submit", function (e) {   // à l'envoi du formulaire
            if (!confirm(form.dataset.confirm)) e.preventDefault();   // on bloque le comportement normal
        });
    });

    // ---- Filtres : envoi automatique quand on change une liste ----
    document.querySelectorAll("select[data-autosubmit]").forEach(function (sel) {   // tous les éléments correspondants
        sel.addEventListener("change", function () { sel.form.submit(); });   // quand la valeur change
    });

    // ---- Formulaire rôle : couleur + aperçu de l'étiquette ----
    const couleur = document.getElementById("couleur");   // on récupère l'élément par son id
    const apercu = document.getElementById("apercuRole");   // on récupère l'élément par son id
    const nom = document.getElementById("nom");   // on récupère l'élément par son id
    if (couleur && apercu) {
        // la couleur est choisie librement par l'administrateur : on la donne au CSS dans la variable --role
        const majCouleur = function () {
            apercu.style.setProperty("--role", couleur.value);
            document.getElementById("couleurCode").textContent = couleur.value.toUpperCase();   // on récupère l'élément par son id
        };
        couleur.addEventListener("input", majCouleur);   // quand on change la couleur
        majCouleur();   // une première fois à l'ouverture de la page
        nom.addEventListener("input", function () { apercu.textContent = nom.value || "Nom du rôle"; });   // pendant la frappe
    }

    // ---- Formulaire rôle : "tout cocher" par groupe de permissions ----
    document.querySelectorAll("[data-check-groupe]").forEach(function (bouton) {   // tous les éléments correspondants
        bouton.addEventListener("click", function () {   // au clic
            const cases = document.querySelectorAll('input[data-groupe="' + bouton.dataset.checkGroupe + '"]:not(:disabled)');   // tous les éléments correspondants
            const toutCoche = Array.from(cases).every(function (c) { return c.checked; });
            cases.forEach(function (c) { c.checked = !toutCoche; });   // pour chaque élément
        });
    });

    // ---- Compteur de permissions cochées ----
    const compteur = document.getElementById("nbPermissions");   // on récupère l'élément par son id
    if (compteur) {
        const majCompteur = function () {
            compteur.textContent = document.querySelectorAll('input[name="permissions[]"]:checked').length;   // tous les éléments correspondants
        };
        document.querySelectorAll('input[name="permissions[]"]').forEach(function (c) { c.addEventListener("change", majCompteur); });   // quand la valeur change
        document.querySelectorAll("[data-check-groupe]").forEach(function (b) { b.addEventListener("click", majCompteur); });   // au clic
    }
});
