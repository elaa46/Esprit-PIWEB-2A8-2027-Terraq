// =========================================================
// infos-catalogue.js : liaison Boutique -> Catalogue (fiche produit de la boutique)
// 1. lit l'adresse de l'API et le nom du produit dans les attributs data- de l'encadré
// 2. appelle l'API JSON du module Produit et Catégorie avec XMLHttpRequest (atelier 6)
// 3. si le catalogue connaît le produit : remplit l'encadré et l'affiche
//    sinon : l'encadré reste caché, la boutique marche seule
// Sécurité : on écrit avec textContent (jamais innerHTML) : rien de ce qui vient de l'API ne devient du HTML.
// =========================================================

// Crée une balise avec sa classe et son texte
function creerBalise(balise, classe, texte) {
    const element = document.createElement(balise);
    element.className = classe;
    element.textContent = texte;
    return element;
}

// Remplit l'encadré avec la réponse de l'API
function afficherInfos(encadre, infos) {
    const titre = creerBalise("h2", "terraq-encadre__titre", "Infos du catalogue");
    titre.id = "titre-infos-catalogue";
    encadre.appendChild(titre);

    const badges = creerBalise("div", "terraq-encadre__badges", "");
    badges.appendChild(creerBalise("span", "terraq-pastille", infos.categorie));
    if (infos.bio) {
        badges.appendChild(creerBalise("span", "terraq-pastille terraq-pastille--bio", "Bio"));
    }
    if (infos.deSaison) {
        badges.appendChild(creerBalise("span", "terraq-pastille terraq-pastille--saison", "De saison"));
    }
    encadre.appendChild(badges);

    encadre.appendChild(creerBalise("p", "terraq-encadre__texte", "Origine : " + infos.origine));

    // sécurité : seulement une adresse de notre site (elle commence par /)
    if (infos.fiche && infos.fiche[0] === "/") {
        const lien = creerBalise("a", "terraq-encadre__lien", "Voir la fiche dans le catalogue →");
        lien.href = infos.fiche;
        encadre.appendChild(lien);
    }
    encadre.hidden = false;                            // tout est prêt : on affiche
}

document.addEventListener("DOMContentLoaded", function () {
    const encadre = document.querySelector("[data-infos-catalogue]");
    if (!encadre) return;                              // module Catalogue absent

    const url = encadre.dataset.api + "?action=produit&nom=" + encodeURIComponent(encadre.dataset.nom);
    const xhr = new XMLHttpRequest();
    xhr.open("GET", url, true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) { // la réponse est arrivée et correcte
            const infos = JSON.parse(xhr.responseText);
            if (infos && infos.categorie) {
                afficherInfos(encadre, infos);
            }
        }
    };
    xhr.send();
});
