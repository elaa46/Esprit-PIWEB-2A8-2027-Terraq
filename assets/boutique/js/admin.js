// =========================================================
// admin.js : interactions du BackOffice
// (le contrôle de saisie est dans validation.js, partagé avec la boutique)
// =========================================================

// ---- Écran de chargement : on le retire quand la page est entièrement chargée ----
window.addEventListener("load", function () {
    document.getElementById("preloader").classList.add("hide");
});

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. Menu latéral sur téléphone ----
    const menuBtn = document.getElementById("menuBtn");
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");   // fond sombre derrière le menu

    function basculerMenu() {
        sidebar.classList.toggle("open");
        overlay.classList.toggle("show");
        menuBtn.setAttribute("aria-expanded", sidebar.classList.contains("open"));
    }
    menuBtn.addEventListener("click", basculerMenu);
    overlay.addEventListener("click", basculerMenu);       // un clic à côté ferme le menu

    // ---- 2. Message : disparaît après 3,5 secondes ----
    document.querySelectorAll(".toast").forEach(function (toast) {
        setTimeout(function () {
            toast.classList.add("hide");
        }, 3500);
    });

    // ---- 3. Demander confirmation avant une suppression ----
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // ---- 4. Listes de filtres et de statuts : envoyées dès qu'on change ----
    document.querySelectorAll("select[data-autosubmit]").forEach(function (liste) {
        liste.addEventListener("change", function () {
            // valeur à confirmer (ex : « Annulée ») : si l'admin refuse, on remet l'ancien statut
            if (liste.value === liste.dataset.confirmValue && !confirm(liste.dataset.confirmMsg)) {
                liste.value = liste.dataset.initial;
            } else {
                liste.form.submit();
            }
        });
    });

    // ---- 5. Formulaires : le bouton montre que l'envoi est en cours (si la saisie est correcte) ----
    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!event.defaultPrevented) {
                form.querySelector("button[type=submit]").classList.add("loading");
            }
        });
    });
});
