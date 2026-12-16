// =========================================================
// paiement.js : page « Finaliser ma commande » (commande.php)
// - change de panneau quand on choisit un mode de paiement
// - met en forme le numéro de carte (groupes de 4) et la date (MM/AA)
// - dessine l'aperçu de la carte pendant la saisie (marque, numéro, nom, date)
// - cartes de test : un clic remplit le formulaire ; bouton « Copier » du RIB
// Le contrôle des valeurs est fait par validation.js (navigateur) et par PHP (serveur).
// =========================================================
document.addEventListener("DOMContentLoaded", function () {
    const radios = document.querySelectorAll("[data-pay-mode]");
    if (!radios.length) return;                                                  // on n'est pas sur la page de paiement

    const panneaux = document.querySelectorAll("[data-pay-panel]");
    const libelle = document.querySelector("[data-submit-label]");
    const total = document.querySelector(".pay-submit").dataset.total;

    // 1. Choix du mode : seul le panneau choisi est actif (les autres sont disabled : ni contrôlés ni envoyés)
    function afficherMode(mode) {
        panneaux.forEach(function (p) {
            const actif = p.dataset.payPanel === mode;
            p.disabled = !actif;
            p.hidden = !actif;
        });
        libelle.textContent = (mode === "Carte bancaire" || mode === "D17 / e-Dinar") ? "Payer " + total : "Confirmer la commande";
    }
    radios.forEach(function (r) {
        r.addEventListener("change", function () { afficherMode(r.value); });
    });

    // 2. Aperçu de la carte
    const numero = document.querySelector("[data-card-number]");
    const nom = document.querySelector("[data-card-name]");
    const exp = document.querySelector("[data-card-exp]");
    const vue = {
        marque: document.querySelector("[data-cv-brand]"),
        numero: document.querySelector("[data-cv-number]"),
        nom: document.querySelector("[data-cv-name]"),
        exp: document.querySelector("[data-cv-exp]"),
        carte: document.querySelector(".card-visual")
    };

    // Marque d'après les premiers chiffres (même règle qu'en PHP : ECommerceController::marqueCarte)
    function marque(chiffres) {
        if (/^4/.test(chiffres)) return "Visa";
        if (/^(5[1-5]|2[2-7])/.test(chiffres)) return "Mastercard";
        if (/^3[47]/.test(chiffres)) return "American Express";
        return "Carte";
    }

    function majNumero() {
        const chiffres = numero.value.replace(/\D/g, "").slice(0, 19);         // seulement des chiffres, 19 maximum
        numero.value = chiffres.replace(/(\d{4})(?=\d)/g, "$1 ");              // « 4242424242 » -> « 4242 4242 42 »
        const m = marque(chiffres);
        vue.marque.textContent = m;
        vue.carte.dataset.brand = m.toLowerCase().replace(/\s/g, "");          // couleur de la carte (CSS)
        const masque = (chiffres + "•".repeat(Math.max(0, 16 - chiffres.length))).replace(/(.{4})(?=.)/g, "$1 ");
        vue.numero.textContent = masque;                                       // « 4242 42•• •••• •••• »
    }
    function majNom() { vue.nom.textContent = nom.value.trim().toUpperCase() || "VOTRE NOM"; }
    function majExp() {
        let v = exp.value.replace(/\D/g, "").slice(0, 4);                      // « 1229 »
        if (v.length >= 3) v = v.slice(0, 2) + "/" + v.slice(2);               // -> « 12/29 »
        exp.value = v;
        vue.exp.textContent = v || "MM/AA";
    }
    if (numero) {
        numero.addEventListener("input", majNumero);
        nom.addEventListener("input", majNom);
        exp.addEventListener("input", majExp);
        majNom();
    }

    // 3. Cartes de test : un clic remplit le numéro (et la date / le CVV s'ils sont vides)
    document.querySelectorAll("[data-test-card]").forEach(function (bouton) {
        bouton.addEventListener("click", function () {
            numero.value = bouton.dataset.testCard;
            majNumero();
            if (!exp.value) { exp.value = "12/29"; majExp(); }
            const cvv = document.getElementById("carteCvv");
            if (!cvv.value) cvv.value = "123";
            [numero, exp, cvv].forEach(function (c) { verifierChamp(c); }); // revérifie : efface les anciennes erreurs
            numero.focus();
        });
    });

    // 4. Copier le RIB de la boutique
    document.querySelectorAll("[data-copy]").forEach(function (bouton) {
        bouton.addEventListener("click", function () {
            const texte = document.querySelector(bouton.dataset.copy).textContent.trim();
            const etiquette = bouton.querySelector("span");
            navigator.clipboard.writeText(texte).then(function () {
                etiquette.textContent = "Copié !";
                setTimeout(function () { etiquette.textContent = "Copier"; }, 1800);
            });
        });
    });

    // 5. Le RIB tapé est affiché par groupes (plus facile à relire), sans dépasser 20 chiffres
    const rib = document.getElementById("virementRib");
    if (rib) {
        rib.addEventListener("input", function () {
            const c = rib.value.replace(/\D/g, "").slice(0, 20);
            rib.value = [c.slice(0, 2), c.slice(2, 5), c.slice(5, 18), c.slice(18)].filter(Boolean).join(" "); // 08 006 0123456789012 34
        });
    }
});
