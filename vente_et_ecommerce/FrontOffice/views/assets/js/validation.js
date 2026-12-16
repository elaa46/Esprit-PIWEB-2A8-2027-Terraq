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
    },

    // ----- Paiement (mêmes règles qu'en PHP dans ECommerceController::validerPaiement) -----
    carte: function (v) {                                                                                          // numéro de carte
        const n = v.replace(/\D/g, "");                                                                            // on garde seulement les chiffres
        if (n.length < 13 || n.length > 19) return "Le numéro de carte contient 13 à 19 chiffres.";
        return luhn(n) ? "" : "Numéro de carte invalide (vérifiez les chiffres).";
    },
    expiration: function (v) {                                                                                     // date MM/AA, pas dépassée
        const m = v.trim().match(/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/);
        if (!m) return "Format attendu : MM/AA (ex : 08/28).";
        const fin = new Date(2000 + parseInt(m[2], 10), parseInt(m[1], 10), 1);                                    // 1er jour du mois suivant
        return fin > new Date() ? "" : "Cette carte est expirée.";
    },
    cvv: function (v) { return /^[0-9]{3,4}$/.test(v.trim()) ? "" : "3 chiffres au dos de la carte (4 pour American Express)."; },
    rib: function (v) { return /^[0-9]{20}$/.test(v.replace(/\s/g, "")) ? "" : "Le RIB tunisien contient exactement 20 chiffres."; },
    d17: function (v) { return /^[0-9]{8}$/.test(v.replace(/\s/g, "")) ? "" : "Numéro D17 : 8 chiffres (votre téléphone)."; }
};

// Algorithme de Luhn : la somme de contrôle de toutes les cartes bancaires
// (on double un chiffre sur deux en partant de la droite ; le total doit être un multiple de 10)
function luhn(numero) {
    let somme = 0;
    for (let i = 0; i < numero.length; i++) {
        let chiffre = parseInt(numero[numero.length - 1 - i], 10);                 // on lit de droite à gauche
        if (i % 2 === 1) {                                                         // un chiffre sur deux...
            chiffre *= 2;                                                          // ...est doublé
            if (chiffre > 9) chiffre -= 9;                                         // 16 -> 1 + 6 = 7
        }
        somme += chiffre;
    }
    return somme % 10 === 0;
}

// Vérifie UN champ et affiche (ou enlève) son message d'erreur
function verifierChamp(champ) {
    if (champ.matches(":disabled")) return true;                                // champ désactivé (ex : mode de paiement non choisi) : pas contrôlé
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
    const ancien = groupe.querySelector(".field-error:not(.js)");               // message écrit par PHP au chargement de la page
    if (ancien) ancien.remove();                                                // le champ a changé : ce message n'est plus à jour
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
                if (premier) {
                    const bloc = premier.closest("details");                    // champ caché dans un bloc repliable ?
                    if (bloc) bloc.open = true;                                 // on l'ouvre pour montrer l'erreur
                    premier.focus();                                            // on place le curseur sur le premier champ faux
                }
            }
        });
    });
});
