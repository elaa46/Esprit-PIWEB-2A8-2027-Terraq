// =========================================================
// TERRAQ Admin : interactions + contrôle de saisie en JavaScript
// =========================================================

// ---- Preloader : retiré quand la page est chargée ----
window.addEventListener("load", function () {
    const preloader = document.getElementById("preloader");
    if (preloader) preloader.classList.add("hide");
});

document.addEventListener("DOMContentLoaded", function () {

    // ---- Menu mobile (sidebar + voile sombre) ----
    const menuBtn = document.getElementById("menuBtn");
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");

    function basculerMenu(ouvrir) {
        sidebar.classList.toggle("open", ouvrir);
        overlay.classList.toggle("show", ouvrir);
        menuBtn.setAttribute("aria-expanded", ouvrir);
    }

    if (menuBtn && sidebar) {
        menuBtn.addEventListener("click", function () { basculerMenu(!sidebar.classList.contains("open")); });
        overlay.addEventListener("click", function () { basculerMenu(false); });
    }

    // ---- Le message (toast) disparaît tout seul ----
    document.querySelectorAll(".toast").forEach(function (t) {
        setTimeout(function () { t.classList.add("hide"); }, 3500);
    });

    // ---- Confirmation avant suppression ----
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // ---- Filtres : envoi automatique quand on change une liste ----
    document.querySelectorAll("select[data-autosubmit]").forEach(function (sel) {
        sel.addEventListener("change", function () { sel.form.submit(); });
    });

    // =====================================================
    // Contrôle de saisie : chaque champ a data-rules="required|min:3|..."
    // =====================================================
    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        const champs = form.querySelectorAll("[data-rules]");

        // vérification en direct quand on quitte un champ
        champs.forEach(function (champ) {
            champ.addEventListener("blur", function () { verifierChamp(champ); });
            champ.addEventListener("input", function () {
                if (champ.closest(".form-group").classList.contains("has-error")) verifierChamp(champ);
            });
        });

        form.addEventListener("submit", function (e) {
            let valide = true;
            champs.forEach(function (champ) {
                if (!verifierChamp(champ)) valide = false;
            });
            if (!valide) {
                e.preventDefault();
                const premier = form.querySelector(".has-error input, .has-error select, .has-error textarea");
                if (premier) premier.focus();
            } else {
                const bouton = form.querySelector("button[type=submit]");
                if (bouton) bouton.classList.add("loading");
            }
        });
    });

    // ---- Aperçu en direct : photo choisie (galerie ou fichier) ----
    const previewImg = document.getElementById("previewImg");
    if (previewImg) {
        document.querySelectorAll("input[name=imageGalerie]").forEach(function (radio) {
            radio.addEventListener("change", function () { previewImg.src = radio.dataset.src; });
        });
        const fichier = document.getElementById("imageFichier");
        if (fichier) {
            fichier.addEventListener("change", function () {
                if (fichier.files[0] && fichier.files[0].type.startsWith("image/")) {
                    previewImg.src = URL.createObjectURL(fichier.files[0]);
                    document.querySelectorAll("input[name=imageGalerie]").forEach(function (r) { r.checked = false; });
                }
            });
        }
    }

    // ---- Aperçu en direct de la carte catégorie ----
    const catPreview = document.getElementById("catPreview");
    if (catPreview) {
        const nom = document.getElementById("nom");
        const description = document.getElementById("description");
        const couleur = document.getElementById("couleur");
        const code = document.getElementById("couleurCode");

        nom.addEventListener("input", function () {
            document.getElementById("previewNom").textContent = nom.value || "Nom de la catégorie";
        });
        description.addEventListener("input", function () {
            document.getElementById("previewDescription").textContent = description.value || "La description apparaîtra ici.";
        });
        couleur.addEventListener("input", function () {
            catPreview.style.setProperty("--cat", couleur.value);
            code.textContent = couleur.value.toUpperCase();
        });
    }

    // ---- Aperçu en direct du calendrier de saison (formulaire produit) ----
    const seasonPreview = document.getElementById("seasonPreview");
    if (seasonPreview) {
        const debut = document.getElementById("moisDebut");
        const fin = document.getElementById("moisFin");
        const categorie = document.getElementById("idCategorie");

        function majSaison() {
            const d = parseInt(debut.value, 10);
            const f = parseInt(fin.value, 10);
            seasonPreview.querySelectorAll("span").forEach(function (span, index) {
                const m = index + 1;
                // même règle que Produit::estDeSaison() en PHP
                const deSaison = d <= f ? (m >= d && m <= f) : (m >= d || m <= f);
                span.classList.toggle("on", deSaison);
            });
        }

        debut.addEventListener("change", majSaison);
        fin.addEventListener("change", majSaison);
        categorie.addEventListener("change", function () {
            const option = categorie.options[categorie.selectedIndex];
            if (option.dataset.couleur) seasonPreview.style.setProperty("--cat", option.dataset.couleur);
        });
    }
});

// Vérifie un champ selon ses règles. Retourne true si le champ est correct.
function verifierChamp(champ) {
    const regles = champ.dataset.rules.split("|");
    const valeur = champ.value.trim();
    let erreur = "";

    for (const regle of regles) {
        const [nom, param] = regle.split(":");

        if (nom === "required" && valeur === "") {
            erreur = "Ce champ est obligatoire.";
        } else if (nom === "min" && valeur !== "" && valeur.length < parseInt(param, 10)) {
            erreur = "Au moins " + param + " caractères.";
        } else if (nom === "max" && valeur.length > parseInt(param, 10)) {
            erreur = "Au maximum " + param + " caractères.";
        } else if (nom === "email" && valeur !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valeur)) {
            erreur = "Adresse e-mail invalide.";
        } else if (nom === "positive" && valeur !== "" && !(parseFloat(valeur.replace(",", ".")) > 0 && /^\d+([.,]\d{1,2})?$/.test(valeur))) {
            erreur = "Entrez un prix supérieur à 0 (ex : 12,50).";
        } else if (nom === "integer" && valeur !== "" && !/^\d+$/.test(valeur)) {
            erreur = "Entrez un nombre entier (0 ou plus).";
        } else if (nom === "hex" && !/^#[0-9A-Fa-f]{6}$/.test(valeur)) {
            erreur = "Couleur invalide.";
        } else if (nom === "image" && champ.files && champ.files[0]) {
            const f = champ.files[0];
            if (!["image/jpeg", "image/png", "image/webp"].includes(f.type)) erreur = "Format accepté : JPG, PNG ou WEBP.";
            else if (f.size > 2 * 1024 * 1024) erreur = "L'image ne doit pas dépasser 2 Mo.";
        }
        if (erreur) break;
    }

    afficherErreur(champ, erreur);
    return erreur === "";
}

// Affiche (ou retire) le message d'erreur sous le champ
function afficherErreur(champ, message) {
    const groupe = champ.closest(".form-group");
    if (!groupe) return;
    let p = groupe.querySelector(".field-error");
    groupe.classList.toggle("has-error", message !== "");
    if (message) {
        if (!p) {
            p = document.createElement("p");
            p.className = "field-error";
            groupe.appendChild(p);
        }
        p.textContent = message;
    } else if (p) {
        p.remove();
    }
}
