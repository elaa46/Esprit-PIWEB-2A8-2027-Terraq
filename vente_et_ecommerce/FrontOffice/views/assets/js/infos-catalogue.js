// =========================================================
// infos-catalogue.js : liaison Boutique -> Catalogue (fiche produit de la boutique)
// 1. lit l'adresse de l'API et le nom du produit dans les attributs data- de l'encadré
// 2. appelle l'API JSON du module Produit et Catégorie (GET, lecture seule)
// 3. si le catalogue connaît le produit : remplit l'encadré et l'affiche
//    sinon (null, erreur, API arrêtée, trop long) : l'encadré reste caché, la boutique marche seule
// Sécurité : on écrit avec textContent (jamais innerHTML) : rien de ce qui vient de l'API ne devient du HTML.
// =========================================================
document.addEventListener("DOMContentLoaded", function () {
    const encadre = document.querySelector("[data-infos-catalogue]");
    if (!encadre) return;                                                      // pas sur une fiche produit

    const url = encadre.dataset.api + "?action=produit&nom=" + encodeURIComponent(encadre.dataset.nom);
    const arret = new AbortController();                                       // pour abandonner si l'API est trop lente
    const minuteur = setTimeout(function () { arret.abort(); }, 4000);         // 4 secondes maximum

    fetch(url, { signal: arret.signal, headers: { "Accept": "application/json" } })
        .then(function (reponse) {
            if (!reponse.ok) throw new Error("HTTP " + reponse.status);         // 400, 404, 500... : on abandonne
            return reponse.json();
        })
        .then(function (infos) {
            if (infos && infos.categorie) afficher(infos);                     // null = produit inconnu du catalogue
        })
        .catch(function () { /* API indisponible : l'encadré reste caché */ })
        .finally(function () { clearTimeout(minuteur); });

    // Petit raccourci : crée un élément avec une classe et un texte
    function creer(balise, classe, texte) {
        const el = document.createElement(balise);
        if (classe) el.className = classe;
        if (texte) el.textContent = texte;
        return el;
    }

    // Construit le contenu de l'encadré à partir de la réponse de l'API
    function afficher(infos) {
        const titre = creer("h2", "terraq-encadre__titre", "Infos du catalogue");
        titre.id = "titre-infos-catalogue";

        const badges = creer("div", "terraq-encadre__badges");
        const categorie = creer("span", "terraq-pastille", infos.categorie);
        if (/^#[0-9a-fA-F]{6}$/.test(infos.couleur)) {                          // couleur de la catégorie (vérifiée avant usage)
            categorie.style.setProperty("--pastille", infos.couleur);
        }
        badges.appendChild(categorie);
        if (infos.bio) badges.appendChild(creer("span", "terraq-pastille terraq-pastille--bio", "Bio"));
        if (infos.deSaison) badges.appendChild(creer("span", "terraq-pastille terraq-pastille--saison", "De saison"));

        const origine = creer("p", "terraq-encadre__texte");
        origine.append("Origine : ");
        origine.appendChild(creer("strong", "", infos.origine));

        encadre.replaceChildren(titre, badges, origine);

        if (typeof infos.fiche === "string" && infos.fiche.charAt(0) === "/") { // lien interne au site seulement
            const lien = creer("a", "terraq-encadre__lien", "Voir la fiche dans le catalogue →");
            lien.href = infos.fiche;
            encadre.appendChild(lien);
        }
        encadre.hidden = false;                                                // on montre l'encadré
    }
});
