// =========================================================
// paiement.js : page « Finaliser ma commande » (commande.php)
// - change de panneau quand on choisit un mode de paiement
// - met en forme le numéro de carte (groupes de 4) et la date (MM/AA)
// - dessine l'aperçu de la carte pendant la saisie
// - cartes de test : un clic remplit le formulaire ; bouton « Copier » du RIB
// Le contrôle des valeurs est fait par validation.js (navigateur) et par PHP (serveur).
// La fonction garderChiffres() vient de validation.js.
// =========================================================

// Met un espace tous les 4 caractères : "42424242" donne "4242 4242"
function grouperPar4(texte) {
    let resultat = "";
    for (let i = 0; i < texte.length; i++) {
        if (i > 0 && i % 4 === 0) {
            resultat += " ";
        }
        resultat += texte[i];
    }
    return resultat;
}

// Marque d'après les premiers chiffres (même règle que marqueCarte() en PHP)
function marqueCarte(chiffres) {
    const deux = Number(chiffres.substring(0, 2));
    if (chiffres[0] === "4") return "Visa";
    if ((deux >= 51 && deux <= 55) || (deux >= 22 && deux <= 27)) return "Mastercard";
    if (deux === 34 || deux === 37) return "American Express";
    return "Carte";
}

document.addEventListener("DOMContentLoaded", function () {
    const numero = document.getElementById("carteNumero");
    if (!numero) return;                               // on n'est pas sur la page de paiement

    const nom = document.getElementById("carteTitulaire");
    const expiration = document.getElementById("carteExpiration");
    const cvv = document.getElementById("carteCvv");
    const rib = document.getElementById("virementRib");

    // ---- 1. Choix du mode : on montre son panneau et on désactive les autres ----
    // (un panneau désactivé n'est ni contrôlé ni envoyé)
    const bouton = document.querySelector(".pay-submit");
    const texteBouton = document.querySelector("[data-submit-label]");

    document.querySelectorAll("[data-pay-mode]").forEach(function (radio) {
        radio.addEventListener("change", function () {
            document.querySelectorAll("[data-pay-panel]").forEach(function (panneau) {
                const choisi = panneau.dataset.payPanel === radio.value;
                panneau.disabled = !choisi;
                panneau.hidden = !choisi;
            });
            if (radio.value === "Carte bancaire" || radio.value === "D17 / e-Dinar") {
                texteBouton.textContent = "Payer " + bouton.dataset.total;
            } else {
                texteBouton.textContent = "Confirmer la commande";
            }
        });
    });

    // ---- 2. Aperçu de la carte ----
    const vueCarte = document.querySelector(".card-visual");
    const vueMarque = document.querySelector("[data-cv-brand]");
    const vueNumero = document.querySelector("[data-cv-number]");
    const vueNom = document.querySelector("[data-cv-name]");
    const vueExpiration = document.querySelector("[data-cv-exp]");

    function majNumero() {
        const chiffres = garderChiffres(numero.value).substring(0, 19); // 19 chiffres maximum
        numero.value = grouperPar4(chiffres);
        vueMarque.textContent = marqueCarte(chiffres);
        vueCarte.dataset.brand = marqueCarte(chiffres); // la couleur de la carte change dans style.css

        let apercu = chiffres;                         // on complète avec des points jusqu'à 16
        while (apercu.length < 16) {
            apercu += "•";
        }
        vueNumero.textContent = grouperPar4(apercu);
    }

    function majNom() {
        if (nom.value.trim() === "") {
            vueNom.textContent = "VOTRE NOM";
        } else {
            vueNom.textContent = nom.value.toUpperCase();
        }
    }

    function majExpiration() {
        let chiffres = garderChiffres(expiration.value).substring(0, 4);
        if (chiffres.length > 2) {                     // la barre s'ajoute toute seule après le mois
            chiffres = chiffres.substring(0, 2) + "/" + chiffres.substring(2);
        }
        expiration.value = chiffres;
        if (chiffres === "") {
            vueExpiration.textContent = "MM/AA";
        } else {
            vueExpiration.textContent = chiffres;
        }
    }

    numero.addEventListener("input", majNumero);
    nom.addEventListener("input", majNom);
    expiration.addEventListener("input", majExpiration);
    majNom();                                          // le nom et la date peuvent être déjà remplis
    majExpiration();

    // ---- 3. Cartes de test : un clic remplit tout ----
    document.querySelectorAll("[data-test-card]").forEach(function (carte) {
        carte.addEventListener("click", function () {
            numero.value = carte.dataset.testCard;
            majNumero();
            if (expiration.value === "") {
                expiration.value = "12/29";
                majExpiration();
            }
            if (cvv.value === "") {
                cvv.value = "123";
            }
            verifierChamp(numero);                     // enlève les messages d'erreur éventuels
            verifierChamp(expiration);
            verifierChamp(cvv);
            numero.focus();
        });
    });

    // ---- 4. RIB : 2 chiffres, 3 chiffres, 13 chiffres, 2 chiffres ----
    rib.addEventListener("input", function () {
        const c = garderChiffres(rib.value).substring(0, 20);
        const groupes = c.substring(0, 2) + " " + c.substring(2, 5) + " " + c.substring(5, 18) + " " + c.substring(18);
        rib.value = groupes.trim();                    // trim() enlève les espaces en trop à la fin
    });

    // ---- 5. Bouton « Copier » du RIB de la boutique ----
    const copier = document.querySelector("[data-copy]");
    copier.addEventListener("click", function () {
        const texte = document.querySelector(copier.dataset.copy).textContent;
        const etiquette = copier.querySelector("span");
        navigator.clipboard.writeText(texte);          // met le texte dans le presse-papiers
        etiquette.textContent = "Copié !";
        setTimeout(function () {
            etiquette.textContent = "Copier";
        }, 1800);
    });
});
