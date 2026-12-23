// =========================================================
// admin.js : interactions du BackOffice + contrôle de saisie en JavaScript
// (le contrôle PHP dans les contrôleurs reste la vraie protection)
// =========================================================

// ---- Preloader : on le retire quand la page est entièrement chargée ----
window.addEventListener("load", function () {
    const preloader = document.getElementById("preloader");                     // le rond de chargement
    if (preloader) preloader.classList.add("hide");                             // la classe "hide" le fait disparaître (CSS)
});

// Le reste attend que le HTML soit prêt
document.addEventListener("DOMContentLoaded", function () {

    // ---- Menu mobile : sidebar + voile sombre ----
    const menuBtn = document.getElementById("menuBtn");                         // bouton "hamburger"
    const sidebar = document.getElementById("sidebar");                         // menu latéral
    const overlay = document.getElementById("overlay");                         // voile derrière le menu

    function basculerMenu(ouvrir) {                                             // ouvre (true) ou ferme (false) le menu
        sidebar.classList.toggle("open", ouvrir);                               // le menu glisse
        overlay.classList.toggle("show", ouvrir);                               // le voile apparaît
        menuBtn.setAttribute("aria-expanded", ouvrir);                          // info pour les lecteurs d'écran
    }

    if (menuBtn && sidebar && overlay) {                                        // seulement si les éléments existent
        menuBtn.addEventListener("click", function () { basculerMenu(!sidebar.classList.contains("open")); }); // clic = inverse l'état
        overlay.addEventListener("click", function () { basculerMenu(false); }); // clic sur le voile = fermer
    }

    // ---- Le message (toast) disparaît tout seul ----
    document.querySelectorAll(".toast").forEach(function (t) {
        setTimeout(function () { t.classList.add("hide"); }, 3500);             // après 3,5 secondes
    });

    // ---- Confirmation avant une suppression ----
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!confirm(form.dataset.confirm)) e.preventDefault();             // "Annuler" = on n'envoie pas
        });
    });

    // ---- Listes à envoi automatique (filtres, changement de statut) ----
    document.querySelectorAll("select[data-autosubmit]").forEach(function (sel) {
        sel.addEventListener("change", function () {
            const valeurRisquee = sel.dataset.confirmValue;                     // ex : "Annulée" demande une confirmation
            if (valeurRisquee && sel.value === valeurRisquee && !confirm(sel.dataset.confirmMsg)) { // l'admin refuse ?
                sel.value = sel.dataset.initial;                                // on remet l'ancienne valeur
                return;                                                         // et on n'envoie rien
            }
            sel.form.submit();                                                  // pas besoin de bouton
        });
    });

    // =====================================================
    // Contrôle de saisie : chaque champ porte data-rules="required|min:3|..."
    // =====================================================
    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        const champs = form.querySelectorAll("[data-rules]");                   // champs à vérifier

        champs.forEach(function (champ) {
            champ.addEventListener("blur", function () { verifierChamp(champ); }); // en quittant le champ
            champ.addEventListener("input", function () {                      // pendant la frappe...
                const groupe = champ.closest(".form-group");
                if (groupe && groupe.classList.contains("has-error")) verifierChamp(champ); // ...seulement s'il était en erreur
            });
        });

        form.addEventListener("submit", function (e) {                          // à l'envoi
            let valide = true;                                                  // on suppose que tout va bien
            champs.forEach(function (champ) {
                if (!verifierChamp(champ)) valide = false;                      // une erreur suffit
            });
            if (!valide) {
                e.preventDefault();                                             // on bloque l'envoi
                const premier = form.querySelector(".has-error input, .has-error select, .has-error textarea");
                if (premier) premier.focus();                                   // curseur sur le premier champ faux
            } else {
                const bouton = form.querySelector("button[type=submit]");
                if (bouton) bouton.classList.add("loading");                    // petit effet "chargement" sur le bouton
            }
        });
    });

    // ---- Aperçu en direct de la photo choisie (galerie ou fichier) ----
    const previewImg = document.getElementById("previewImg");                   // l'image d'aperçu
    if (previewImg) {
        document.querySelectorAll("input[name=imageGalerie]").forEach(function (radio) {
            radio.addEventListener("change", function () { previewImg.src = radio.dataset.src; }); // image de la galerie
        });
        const fichier = document.getElementById("imageFichier");                // champ "importer une photo"
        if (fichier) {
            fichier.addEventListener("change", function () {
                if (fichier.files[0] && fichier.files[0].type.startsWith("image/")) { // c'est bien une image
                    previewImg.src = URL.createObjectURL(fichier.files[0]);     // aperçu local, sans envoyer
                    document.querySelectorAll("input[name=imageGalerie]").forEach(function (r) { r.checked = false; }); // on décoche la galerie
                }
            });
        }
    }

    // ---- Aperçu en direct de la carte catégorie (formulaire catégorie) ----
    const catPreview = document.getElementById("catPreview");                   // la carte d'aperçu
    if (catPreview) {
        const nom = document.getElementById("nom");                             // champ nom
        const description = document.getElementById("description");             // champ description
        const couleur = document.getElementById("couleur");                     // sélecteur de couleur
        const code = document.getElementById("couleurCode");                    // texte #RRGGBB

        nom.addEventListener("input", function () {
            document.getElementById("previewNom").textContent = nom.value || "Nom de la catégorie"; // titre de la carte
        });
        description.addEventListener("input", function () {
            document.getElementById("previewDescription").textContent = description.value || "La description apparaîtra ici."; // texte de la carte
        });
        couleur.addEventListener("input", function () {
            catPreview.style.setProperty("--cat", couleur.value);               // la variable CSS --cat change la couleur
            code.textContent = couleur.value.toUpperCase();                     // on affiche le code
        });
    }

    // ---- Aperçu en direct du calendrier de saison (formulaire produit) ----
    const seasonPreview = document.getElementById("seasonPreview");             // les 12 cases des mois
    if (seasonPreview) {
        const debut = document.getElementById("moisDebut");                     // liste "début de saison"
        const fin = document.getElementById("moisFin");                         // liste "fin de saison"
        const categorie = document.getElementById("idCategorie");               // liste des catégories

        function majSaison() {                                                  // recalcule les cases allumées
            const d = parseInt(debut.value, 10);                                // mois de début
            const f = parseInt(fin.value, 10);                                  // mois de fin
            seasonPreview.querySelectorAll("span").forEach(function (span, index) {
                const m = index + 1;                                            // index 0 = janvier
                const deSaison = d <= f ? (m >= d && m <= f) : (m >= d || m <= f); // même règle que ProduitController::estDeSaison()
                span.classList.toggle("on", deSaison);                          // case colorée ou non
            });
        }

        debut.addEventListener("change", majSaison);                            // on recalcule à chaque changement
        fin.addEventListener("change", majSaison);
        categorie.addEventListener("change", function () {                      // couleur de la catégorie choisie
            const option = categorie.options[categorie.selectedIndex];
            if (option.dataset.couleur) seasonPreview.style.setProperty("--cat", option.dataset.couleur);
        });
    }
});

// Vérifie un champ selon ses règles. Renvoie true si le champ est correct.
function verifierChamp(champ) {
    const regles = champ.dataset.rules.split("|");                              // "required|min:3" -> ["required", "min:3"]
    const valeur = champ.value.trim();                                          // valeur sans espaces autour
    let erreur = "";                                                            // pas d'erreur au départ

    for (const regle of regles) {                                               // on teste chaque règle
        const [nom, param] = regle.split(":");                                  // "min:3" -> "min" et "3"

        if (nom === "required" && valeur === "") {                              // obligatoire
            erreur = "Ce champ est obligatoire.";
        } else if (nom === "min" && valeur !== "" && valeur.length < parseInt(param, 10)) { // trop court
            erreur = "Au moins " + param + " caractères.";
        } else if (nom === "max" && valeur.length > parseInt(param, 10)) {      // trop long
            erreur = "Au maximum " + param + " caractères.";
        } else if (nom === "email" && valeur !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valeur)) { // e-mail
            erreur = "Adresse e-mail invalide.";
        } else if (nom === "positive" && valeur !== "" && !(parseFloat(valeur.replace(",", ".")) > 0 && /^\d+([.,]\d{1,2})?$/.test(valeur))) { // prix
            erreur = "Entrez un prix supérieur à 0 (ex : 12,50).";
        } else if (nom === "phone" && valeur !== "" && !/^[0-9 ]{8,12}$/.test(valeur)) { // téléphone tunisien
            erreur = "Numéro invalide (8 chiffres).";
        } else if (nom === "integer" && valeur !== "" && !/^\d+$/.test(valeur)) { // entier
            erreur = "Entrez un nombre entier (0 ou plus).";
        } else if (nom === "hex" && !/^#[0-9A-Fa-f]{6}$/.test(valeur)) {        // couleur #RRGGBB
            erreur = "Couleur invalide.";
        } else if (nom === "image" && champ.files && champ.files[0]) {          // fichier image
            const f = champ.files[0];                                           // le fichier choisi
            if (!["image/jpeg", "image/png", "image/webp"].includes(f.type)) erreur = "Format accepté : JPG, PNG ou WEBP."; // type
            else if (f.size > 2 * 1024 * 1024) erreur = "L'image ne doit pas dépasser 2 Mo."; // taille
        }
        if (erreur) break;                                                      // on garde la première erreur
    }

    afficherErreur(champ, erreur);                                              // on affiche (ou on efface) le message
    return erreur === "";                                                       // true = champ correct
}

// Affiche (ou retire) le message d'erreur sous le champ
function afficherErreur(champ, message) {
    const groupe = champ.closest(".form-group");                                // bloc du champ
    if (!groupe) return;                                                        // pas de bloc : rien à faire
    let p = groupe.querySelector(".field-error");                               // message déjà présent ?
    groupe.classList.toggle("has-error", message !== "");                       // bordure rouge si erreur
    if (message) {
        if (!p) {                                                               // pas encore de paragraphe : on le crée
            p = document.createElement("p");
            p.className = "field-error";
            groupe.appendChild(p);
        }
        p.textContent = message;                                                // texte simple (pas de HTML)
    } else if (p) {
        p.remove();                                                             // plus d'erreur : on enlève le message
    }
}
