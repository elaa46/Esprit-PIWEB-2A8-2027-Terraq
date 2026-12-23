// =========================================================
// main.js : interactions du FrontOffice de la boutique
// (menu, animations, panier sans rechargement, confirmations)
// =========================================================

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. Barre de navigation : ombre quand on descend dans la page ----
    const navbar = document.getElementById("navbar");
    window.addEventListener("scroll", function () {
        if (window.scrollY > 10) {
            navbar.classList.add("scrolled");
        } else {
            navbar.classList.remove("scrolled");
        }
    });

    // ---- 2. Menu du téléphone ----
    const menuBtn = document.getElementById("menuBtn");
    const navLinks = document.getElementById("navLinks");
    menuBtn.addEventListener("click", function () {
        navLinks.classList.toggle("open");
        menuBtn.setAttribute("aria-expanded", navLinks.classList.contains("open"));
    });

    // ---- 3. Apparition des blocs quand on descend ----
    // Un bloc est visible si son haut est au-dessus du bas de l'écran.
    // On lui ajoute la classe "revealed" : l'animation est dans style.css.
    const blocs = document.querySelectorAll(".reveal, .bar-track");
    function montrerBlocs() {
        blocs.forEach(function (bloc) {
            if (bloc.getBoundingClientRect().top < window.innerHeight - 40) {
                bloc.classList.add("revealed");
            }
        });
    }
    window.addEventListener("scroll", montrerBlocs);
    window.addEventListener("resize", montrerBlocs);   // la fenêtre change de taille
    montrerBlocs();                                    // les blocs déjà à l'écran

    // ---- 4. Message envoyé par PHP : disparaît après 3,5 secondes ----
    document.querySelectorAll(".toast[data-auto-hide]").forEach(function (toast) {
        setTimeout(function () {
            toast.classList.remove("show");
        }, 3500);
    });

    // ---- 5. Boutons + et - des quantités ----
    document.querySelectorAll(".qty").forEach(function (zone) {
        const input = zone.querySelector("input");
        const envoyer = zone.hasAttribute("data-autosubmit"); // dans le panier : on enregistre tout de suite

        zone.querySelectorAll("button").forEach(function (bouton) {
            bouton.addEventListener("click", function () {
                let quantite = Number(input.value) + Number(bouton.dataset.step); // data-step vaut 1 ou -1
                if (quantite > Number(input.max)) {
                    quantite = Number(input.max);
                }
                if (quantite < 1) {
                    quantite = 1;
                }
                input.value = quantite;
                if (envoyer) {
                    input.form.submit();
                }
            });
        });
        if (envoyer) {
            input.addEventListener("change", function () {
                input.form.submit();
            });
        }
    });

    // ---- 6. Ajouter au panier sans recharger la page ----
    document.querySelectorAll("form.ajax-cart").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            envoyerAuPanier(form);
        });
    });

    // ---- 7. Retirer une ligne du panier : elle glisse, puis le formulaire part ----
    document.querySelectorAll("form.remove-line").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            form.closest(".cart-item").classList.add("removing");
            setTimeout(function () {
                form.submit();
            }, 300);
        });
    });

    // ---- 8. Demander confirmation avant une action importante ----
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // ---- 9. Paiement : le bouton montre que la commande part (si la saisie est correcte) ----
    document.querySelectorAll("form[data-loading]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!event.defaultPrevented) {             // validation.js n'a pas bloqué l'envoi
                form.querySelector("button[type=submit]").classList.add("loading");
            }
        });
    });

    // ---- 10. Filtres de la boutique : envoyés dès qu'on change un choix ----
    document.querySelectorAll("[data-autosubmit-change]").forEach(function (champ) {
        champ.addEventListener("change", function () {
            champ.form.submit();
        });
    });

    // ---- 11. Compteurs de l'accueil : de 0 jusqu'au vrai nombre ----
    document.querySelectorAll("[data-count]").forEach(function (element) {
        const fin = Number(element.dataset.count);
        let actuel = 0;
        const minuteur = setInterval(function () {
            if (actuel < fin) {
                actuel++;
            } else {
                clearInterval(minuteur);
            }
            element.textContent = actuel;
        }, 40);
    });

    // ---- 12. Bouton « Imprimer le reçu » (la mise en page est dans @media print de style.css) ----
    document.querySelectorAll("[data-imprimer]").forEach(function (bouton) {
        bouton.addEventListener("click", function () {
            window.print();
        });
    });
});

// ---------- Fonctions ----------

// Envoie le formulaire à panier.php avec XMLHttpRequest (atelier 6) et lit la réponse JSON :
// {"ok": true, "message": "Miel ajouté au panier.", "count": 3}
function envoyerAuPanier(form) {
    const bouton = form.querySelector("button[type=submit]");
    bouton.classList.add("loading");

    const donnees = new FormData(form);                // tous les champs du formulaire
    donnees.append("ajax", "1");                       // demande à PHP une réponse JSON

    const xhr = new XMLHttpRequest();
    // getAttribute : le formulaire a aussi un champ nommé « action », donc form.action donnerait ce champ
    xhr.open("POST", form.getAttribute("action"), true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {                    // 4 = la réponse est arrivée
            bouton.classList.remove("loading");
            if (xhr.status === 200) {                  // 200 = tout va bien
                const reponse = JSON.parse(xhr.responseText);
                if (reponse.ok) {
                    afficherToast(reponse.message, "success");
                    majCompteur(reponse.count);
                    bouton.classList.add("added");
                    setTimeout(function () {
                        bouton.classList.remove("added");
                    }, 900);
                } else {
                    afficherToast(reponse.message, "error");
                }
            } else {
                form.submit();                         // problème : envoi normal, avec rechargement
            }
        }
    };
    xhr.send(donnees);
}

// Affiche un petit message en bas de l'écran pendant 2,6 secondes
function afficherToast(message, type) {
    const ancien = document.getElementById("jsToast");
    if (ancien) {
        ancien.remove();                               // un seul message à la fois
    }
    const toast = document.createElement("div");
    toast.id = "jsToast";
    toast.className = "toast show toast-" + type;
    toast.setAttribute("role", "status");
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(function () {
        toast.remove();
    }, 2600);
}

// Met à jour la pastille du panier et la fait rebondir
function majCompteur(nombre) {
    const badge = document.getElementById("cartCount");
    badge.textContent = nombre;
    badge.classList.remove("hidden");
    badge.classList.add("bump");
    setTimeout(function () {
        badge.classList.remove("bump");
    }, 500);
    document.getElementById("cartBtn").setAttribute("aria-label", "Panier, " + nombre + " article(s)");
}
