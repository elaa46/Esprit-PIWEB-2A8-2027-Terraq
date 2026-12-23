// =========================================================
// validation.js : contrôle de saisie des formulaires côté navigateur
// (utilisé par la boutique ET par l'administration)
// Chaque champ porte ses règles dans data-rules="required|email|min:3"
// IMPORTANT : ce contrôle aide l'utilisateur, mais le vrai contrôle reste en PHP
// =========================================================

// ---------- Petites fonctions sur les textes ----------

// Garde seulement les chiffres d'un texte : "42 a1" donne "421"
function garderChiffres(texte) {
    let resultat = "";
    for (let i = 0; i < texte.length; i++) {
        if (texte[i] >= "0" && texte[i] <= "9") {
            resultat += texte[i];
        }
    }
    return resultat;
}

// Vrai si le texte contient seulement des chiffres (les espaces sont acceptés)
function seulementChiffres(texte) {
    return /^[0-9 ]+$/.test(texte);
}

// Numéro de carte : même calcul que numeroCarteValide() en PHP.
// De droite à gauche, on double un chiffre sur deux, on additionne tout,
// et le total doit être un multiple de 10. Il détecte les fautes de frappe.
function numeroCarteValide(numero) {
    let somme = 0;
    let doubler = false;
    for (let i = numero.length - 1; i >= 0; i--) {
        let chiffre = Number(numero[i]);
        if (doubler) {
            chiffre = chiffre * 2;
            if (chiffre > 9) {
                chiffre = chiffre - 9;
            }
        }
        somme = somme + chiffre;
        doubler = !doubler;
    }
    return somme % 10 === 0;
}

// Date MM/AA pas encore dépassée
function dateCarteValide(texte) {
    const mois = Number(texte.substring(0, 2));
    const annee = 2000 + Number(texte.substring(3, 5));
    const aujourdhui = new Date();
    if (annee === aujourdhui.getFullYear()) {
        return mois >= aujourdhui.getMonth() + 1;      // getMonth() commence à 0 pour janvier
    }
    return annee > aujourdhui.getFullYear();
}

// ---------- Les règles ----------
// Renvoie le message d'erreur d'une règle, ou "" si la valeur est correcte
function messageErreur(regle, valeur, parametre) {
    const chiffres = garderChiffres(valeur);

    switch (regle) {
        case "required":
            if (valeur === "") return "Ce champ est obligatoire.";
            break;
        case "min":
            if (valeur.length < Number(parametre)) return parametre + " caractères minimum.";
            break;
        case "max":
            if (valeur.length > Number(parametre)) return parametre + " caractères maximum.";
            break;
        case "email":
            // quelque chose + @ + quelque chose + . + 2 caractères ou plus
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valeur)) return "Adresse e-mail invalide.";
            break;
        case "lettres":
            // \p{L} = n'importe quelle lettre, même avec un accent
            if (!/^[\p{L} '\-]+$/u.test(valeur)) return "Seulement des lettres, espaces, ' et -.";
            break;
        case "phone":
            if (!/^[0-9 ]{8,12}$/.test(valeur)) return "Numéro invalide (8 chiffres).";
            break;
        case "integer":
            if (!/^[0-9]+$/.test(valeur)) return "Entrez un nombre entier.";
            break;
        case "carte":
            if (chiffres.length < 13 || chiffres.length > 19) return "Le numéro de carte contient 13 à 19 chiffres.";
            if (!numeroCarteValide(chiffres)) return "Numéro de carte invalide (vérifiez les chiffres).";
            break;
        case "expiration":
            // mois de 01 à 12, une barre, puis 2 chiffres
            if (!/^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(valeur)) return "Format attendu : MM/AA (ex : 08/28).";
            if (!dateCarteValide(valeur)) return "Cette carte est expirée.";
            break;
        case "cvv":
            if (!/^[0-9]{3,4}$/.test(valeur)) return "3 chiffres au dos de la carte (4 pour American Express).";
            break;
        case "rib":
            if (!seulementChiffres(valeur) || chiffres.length !== 20) return "Le RIB tunisien contient exactement 20 chiffres.";
            break;
        case "d17":
            if (!seulementChiffres(valeur) || chiffres.length !== 8) return "Numéro D17 : 8 chiffres (votre téléphone).";
            break;
    }
    return "";
}

// ---------- Vérifier un champ ----------

// Vérifie UN champ et affiche (ou enlève) son message d'erreur. Renvoie true si le champ est correct.
function verifierChamp(champ) {
    // champ d'un mode de paiement non choisi : on ne le contrôle pas
    if (champ.disabled || champ.closest("fieldset[disabled]")) {
        return true;
    }

    const regles = champ.dataset.rules.split("|");     // "required|min:3" donne ["required", "min:3"]
    const valeur = champ.value.trim();
    let message = "";
    for (let i = 0; i < regles.length; i++) {
        const morceaux = regles[i].split(":");         // "min:3" donne ["min", "3"]
        const nom = morceaux[0];
        const parametre = morceaux[1];
        // on garde la première erreur trouvée ; un champ vide n'est contrôlé que par "required"
        if (message === "" && (valeur !== "" || nom === "required")) {
            message = messageErreur(nom, valeur, parametre);
        }
    }
    afficherErreur(champ, message);
    return message === "";
}

// Affiche le message sous le champ, ou l'enlève si le message est vide
function afficherErreur(champ, message) {
    const groupe = champ.closest(".form-group");
    if (!groupe) return;

    const ancien = groupe.querySelector(".field-error");
    if (ancien) {
        ancien.remove();
    }
    if (message === "") {
        groupe.classList.remove("has-error");
        champ.removeAttribute("aria-invalid");
    } else {
        const p = document.createElement("p");
        p.className = "field-error";
        p.textContent = message;
        groupe.appendChild(p);
        groupe.classList.add("has-error");
        champ.setAttribute("aria-invalid", "true");
    }
}

// ---------- Brancher le contrôle sur les formulaires data-validate ----------
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        const champs = form.querySelectorAll("[data-rules]");

        champs.forEach(function (champ) {
            // quand on quitte le champ
            champ.addEventListener("blur", function () {
                verifierChamp(champ);
            });
            // pendant qu'on corrige une erreur
            champ.addEventListener("input", function () {
                if (champ.closest(".has-error")) {
                    verifierChamp(champ);
                }
            });
        });

        // à l'envoi : on vérifie tout, et on bloque l'envoi s'il y a une erreur
        form.addEventListener("submit", function (event) {
            let premierFaux = null;
            champs.forEach(function (champ) {
                const correct = verifierChamp(champ);
                if (!correct && premierFaux === null) {
                    premierFaux = champ;
                }
            });
            if (premierFaux !== null) {
                event.preventDefault();
                const bloc = premierFaux.closest("details"); // coordonnées repliées : on les ouvre
                if (bloc) {
                    bloc.open = true;
                }
                premierFaux.focus();
            }
        });
    });
});
