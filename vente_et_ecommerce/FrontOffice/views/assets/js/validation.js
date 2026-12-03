// =========================================================
// validation.js : contrôle de saisie des formulaires côté navigateur
// Chaque champ porte ses règles dans data-rules="required|email|min:3"
// IMPORTANT : ce contrôle aide l'utilisateur, mais le vrai contrôle reste en PHP
// =========================================================

// Les règles : chacune renvoie un message d'erreur, ou "" si la valeur est correcte
const regles = {
    required: function (v) { return v.trim() === "" ? "Ce champ est obligatoire." : ""; },                       // champ vide interdit
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? "" : "Adresse e-mail invalide."; }, // forme nom@domaine.tn
    username: function (v) { return /^[a-zA-Z0-9_-]{3,50}$/.test(v) ? "" : "3 à 50 caractères : lettres, chiffres, _ ou -."; }, // même règle qu'en PHP
    strong: function (v) {                                                                                         // mot de passe fort
        return (v.length >= 8 && /[A-Z]/.test(v) && /[0-9]/.test(v)) ? "" : "8 caractères minimum, une majuscule et un chiffre.";
    },
    min: function (v, n) { return v.trim().length >= n ? "" : n + " caractères minimum."; },                    // longueur minimale
    max: function (v, n) { return v.trim().length <= n ? "" : n + " caractères maximum."; },                    // longueur maximale
    lettres: function (v) { return /^[\p{L} '\-]+$/u.test(v.trim()) ? "" : "Seulement des lettres, espaces, ' et -."; }, // même règle qu'en PHP (nom)
    phone: function (v) { return /^[0-9 ]{8,12}$/.test(v.trim()) ? "" : "Numéro invalide (8 chiffres)."; },    // téléphone tunisien
    positive: function (v) { return parseFloat(v.replace(",", ".")) > 0 ? "" : "Entrez un nombre supérieur à 0."; }, // prix
    integer: function (v) { return /^[0-9]+$/.test(v.trim()) ? "" : "Entrez un nombre entier."; },             // quantité, stock
    same: function (v, autreId) {                                                                                  // confirmation (ex : same:password)
        const autre = document.getElementById(autreId);                                                            // l'autre champ
        return autre && autre.value === v ? "" : "Les deux valeurs ne sont pas identiques.";
    }
};

// Vérifie UN champ et affiche (ou enlève) son message d'erreur
function verifierChamp(champ) {
    const groupe = champ.closest(".form-group");                                // le bloc qui entoure le champ
    const liste = (champ.dataset.rules || "").split("|").filter(Boolean);       // "required|email" -> ["required", "email"]
    let message = "";                                                           // pas d'erreur au départ

    for (const r of liste) {                                                    // on teste chaque règle dans l'ordre
        const [nom, param] = r.split(":");                                      // "min:3" -> nom = "min", param = "3"
        if (nom !== "required" && champ.value.trim() === "") continue;          // champ vide et pas obligatoire : on ne teste pas le reste
        if (regles[nom]) {                                                      // la règle existe ?
            message = regles[nom](champ.value, param);                          // on l'applique
        }
        if (message) break;                                                     // on garde la première erreur trouvée
    }

    if (!groupe) return message === "";                                         // pas de bloc : on renvoie juste le résultat
    let zone = groupe.querySelector(".field-error.js");                         // message déjà affiché par ce script ?
    if (message) {                                                              // il y a une erreur
        if (!zone) {                                                            // on crée la zone du message
            zone = document.createElement("p");
            zone.className = "field-error js";
            groupe.appendChild(zone);
        }
        zone.textContent = message;                                             // textContent : pas de HTML injecté
        groupe.classList.add("has-error");                                      // bordure rouge (CSS)
        champ.setAttribute("aria-invalid", "true");                             // info pour les lecteurs d'écran
    } else {                                                                    // pas d'erreur
        if (zone) zone.remove();                                                // on enlève l'ancien message
        groupe.classList.remove("has-error");                                   // bordure normale
        champ.removeAttribute("aria-invalid");
    }
    return message === "";                                                      // true = champ correct
}

// Branche le contrôle sur tous les formulaires qui ont l'attribut data-validate
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        const champs = form.querySelectorAll("[data-rules]");                   // les champs à contrôler

        champs.forEach(function (champ) {
            champ.addEventListener("blur", function () { verifierChamp(champ); }); // quand on quitte le champ
            champ.addEventListener("input", function () {                      // pendant la frappe...
                if (champ.closest(".has-error")) verifierChamp(champ);         // ...on revérifie seulement s'il était en erreur
            });
        });

        form.addEventListener("submit", function (e) {                          // à l'envoi du formulaire
            let toutEstBon = true;                                              // on suppose que tout va bien
            champs.forEach(function (champ) {
                if (!verifierChamp(champ)) toutEstBon = false;                  // un seul champ faux suffit
            });
            if (!toutEstBon) {                                                  // au moins une erreur
                e.preventDefault();                                             // on bloque l'envoi
                const premier = form.querySelector(".has-error input, .has-error select, .has-error textarea");
                if (premier) premier.focus();                                   // on place le curseur sur le premier champ faux
            }
        });
    });
});
