// =========================================================
// Contrôle de saisie en JavaScript (FrontOffice + BackOffice)
// Chaque champ déclare ses règles : data-rules="required|nom|min:2"
// Les mêmes règles sont vérifiées une 2e fois en PHP (le JS peut être désactivé).
// =========================================================

const REGLES = {
    required: function (v) { return v === "" ? "Ce champ est obligatoire." : ""; },   // champ obligatoire
    min:      function (v, p) { return v !== "" && v.length < p ? "Au moins " + p + " caractères." : ""; },   // longueur minimale
    max:      function (v, p) { return v.length > p ? "Au maximum " + p + " caractères." : ""; },   // longueur maximale
    email:    function (v) { return v !== "" && !/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v) ? "Adresse e-mail invalide." : ""; },   // format d'e-mail
    nom:      function (v) { return v !== "" && !/^[\p{L}][\p{L} '\-]{1,49}$/u.test(v) ? "Lettres uniquement (2 caractères minimum)." : ""; },   // lettres uniquement
    telephone: function (v) { return v !== "" && !/^[2-9][0-9]{7}$/.test(v.replace(/\s/g, "")) ? "Numéro tunisien à 8 chiffres (ex : 22 123 456)." : ""; },   // téléphone tunisien (8 chiffres)
    code:     function (v) { return v !== "" && !/^[A-Z][A-Z_]{2,29}$/.test(v) ? "MAJUSCULES et _ uniquement (ex : CONSEILLER)." : ""; },   // code en MAJUSCULES
    hex:      function (v) { return !/^#[0-9A-Fa-f]{6}$/.test(v) ? "Couleur invalide." : ""; },   // couleur #RRGGBB
    motdepasse: function (v) {   // mot de passe fort
        if (v === "") return "";
        if (v.length < 8) return "Au moins 8 caractères.";   // trop court
        if (!/[A-Z]/.test(v)) return "Ajoutez au moins une majuscule.";   // il manque une majuscule
        if (!/[a-z]/.test(v)) return "Ajoutez au moins une minuscule.";   // il manque une minuscule
        if (!/[0-9]/.test(v)) return "Ajoutez au moins un chiffre.";   // il manque un chiffre
        return "";   // pas d'erreur
    },
    // same:idDuChamp → doit être identique à un autre champ (confirmation du mot de passe)
    same:     function (v, p) {
        const autre = document.getElementById(p);   // on récupère l'élément par son id
        return autre && v !== autre.value ? "Les deux mots de passe ne sont pas identiques." : "";
    },
    checked:  function (v, p, champ) { return !champ.checked ? "Cette case doit être cochée." : ""; },   // case à cocher obligatoire
    image:    function (v, p, champ) {   // fichier image (type et taille)
        const f = champ.files && champ.files[0];   // fichier choisi
        if (!f) return "";
        if (!["image/jpeg", "image/png", "image/webp"].includes(f.type)) return "Format accepté : JPG, PNG ou WEBP.";
        if (f.size > 1024 * 1024) return "La photo ne doit pas dépasser 1 Mo.";
        return "";   // pas d'erreur
    }
};

// Vérifie un champ. Retourne true s'il est correct.
function verifierChamp(champ) {
    const valeur = champ.type === "file" ? "" : champ.value.trim();
    let erreur = "";
    for (const regle of champ.dataset.rules.split("|")) {   // découpe le texte en morceaux
        const [nom, param] = regle.split(":");   // découpe le texte en morceaux
        if (REGLES[nom]) {
            erreur = REGLES[nom](valeur, param, champ);
            if (erreur) break;
        }
    }
    afficherErreur(champ, erreur);
    return erreur === "";
}

// Affiche ou retire le message d'erreur sous le champ
function afficherErreur(champ, message) {
    const groupe = champ.closest(".form-group");
    if (!groupe) return;
    let p = groupe.querySelector(".field-error");   // premier élément correspondant
    groupe.classList.toggle("has-error", message !== "");   // ajoute ou retire la classe CSS
    champ.setAttribute("aria-invalid", message !== "");   // info pour les lecteurs d'écran
    if (message) {
        if (!p) {
            p = document.createElement("p");   // nouvel élément HTML
            p.className = "field-error";
            groupe.appendChild(p);   // on l'ajoute dans la page
        }
        p.textContent = message;   // texte simple (pas de HTML injecté)
    } else if (p) {
        p.remove();   // on retire l'élément
    }
}

// Force du mot de passe : 0 à 4
function forceMotDePasse(v) {
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;   // il manque une majuscule
    if (/[0-9]/.test(v)) score++;   // il manque un chiffre
    if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
    return score;
}

document.addEventListener("DOMContentLoaded", function () {   // quand le HTML est prêt

    // ---- Formulaires à valider ----
    document.querySelectorAll("form[data-validate]").forEach(function (form) {   // tous les éléments correspondants
        const champs = form.querySelectorAll("[data-rules]");   // tous les éléments correspondants

        champs.forEach(function (champ) {   // pour chaque élément
            const evenement = (champ.type === "checkbox" || champ.type === "file" || champ.tagName === "SELECT") ? "change" : "blur";
            champ.addEventListener(evenement, function () { verifierChamp(champ); });
            champ.addEventListener("input", function () {   // pendant la frappe
                const groupe = champ.closest(".form-group");
                if (groupe && groupe.classList.contains("has-error")) verifierChamp(champ);
            });
        });

        form.addEventListener("submit", function (e) {   // à l'envoi du formulaire
            let valide = true;
            champs.forEach(function (champ) {   // pour chaque élément
                if (!verifierChamp(champ)) valide = false;
            });
            if (!valide) {
                e.preventDefault();   // on bloque le comportement normal
                const premier = form.querySelector(".has-error input, .has-error select, .has-error textarea");   // premier élément correspondant
                if (premier) premier.focus();   // curseur placé dans le champ
            } else {
                const bouton = form.querySelector("button[type=submit]");   // premier élément correspondant
                if (bouton) bouton.classList.add("loading");   // ajoute une classe CSS (lance l'effet)
            }
        });
    });

    // ---- Jauge de force du mot de passe ----
    document.querySelectorAll("input[data-strength]").forEach(function (input) {   // tous les éléments correspondants
        const jauge = document.getElementById(input.dataset.strength);   // on récupère l'élément par son id
        const textes = ["Trop court", "Faible", "Moyen", "Bon", "Excellent"];
        input.addEventListener("input", function () {   // pendant la frappe
            const score = input.value ? forceMotDePasse(input.value) : 0;
            jauge.dataset.score = input.value ? score : "";   // lecture d'un attribut data-
            jauge.querySelector(".strength-text").textContent = input.value ? textes[score] : "";   // premier élément correspondant
        });
    });

    // ---- Afficher / masquer le mot de passe ----
    document.querySelectorAll(".toggle-mdp").forEach(function (bouton) {   // tous les éléments correspondants
        bouton.addEventListener("click", function () {   // au clic
            const input = document.getElementById(bouton.dataset.target);   // on récupère l'élément par son id
            const visible = input.type === "text";
            input.type = visible ? "password" : "text";
            bouton.setAttribute("aria-pressed", !visible);   // info pour les lecteurs d'écran
            bouton.setAttribute("aria-label", visible ? "Afficher le mot de passe" : "Masquer le mot de passe");   // info pour les lecteurs d'écran
        });
    });

    // ---- Aperçu de la photo de profil avant envoi ----
    document.querySelectorAll("input[data-preview]").forEach(function (input) {   // tous les éléments correspondants
        input.addEventListener("change", function () {   // quand la valeur change
            const cible = document.getElementById(input.dataset.preview);   // on récupère l'élément par son id
            const f = input.files[0];   // fichier choisi
            if (f && f.type.startsWith("image/") && cible) {
                cible.innerHTML = "";
                const img = document.createElement("img");   // nouvel élément HTML
                img.src = URL.createObjectURL(f);   // aperçu local de l'image
                img.alt = "Aperçu";
                img.className = "avatar avatar-xl";
                cible.appendChild(img);   // on l'ajoute dans la page
            }
        });
    });
});
