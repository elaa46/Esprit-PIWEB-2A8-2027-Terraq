<?php
// Formulaire d'ajout / de modification d'une commande.
// Variables : $commande, $erreurs, $modeEdition, $villes, $modes, $statuts
$action = $modeEdition ? url('commande-modifier', ['id' => $commande['idCommande']]) : url('commande-ajouter'); // adresse d'envoi
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2><?php echo $modeEdition ? 'Modifier la commande ' . e($commande['reference']) : 'Nouvelle commande'; ?></h2> <!-- titre de section -->
        <p class="muted"><a href="<?php echo url('commandes'); ?>">Commandes</a> / <?php echo $modeEdition ? 'Modifier' : 'Ajouter'; ?></p> <!-- texte secondaire -->
    </div>
</div>

<section class="card form-card"> <!-- section « card » -->
    <?php if ($erreurs): ?><div class="alert" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

    <!-- novalidate : contrôle JS (admin.js) + contrôle PHP (ECommerceController::validerFormulaire) -->
    <form method="post" action="<?php echo e($action); ?>" novalidate data-validate> <!-- formulaire envoyé en POST -->
        <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['nomClient']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="nomClient">Nom du client</label> <!-- étiquette du champ -->
                <input type="text" id="nomClient" name="nomClient" value="<?php echo e($commande['nomClient']); ?>" data-rules="required|min:3|max:100"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('nomClient', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo isset($erreurs['emailClient']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="emailClient">E-mail</label> <!-- étiquette du champ -->
                <input type="email" id="emailClient" name="emailClient" value="<?php echo e($commande['emailClient']); ?>" data-rules="required|email"> <!-- champ de saisie (email) -->
                <?php echo erreurChamp('emailClient', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['telephoneClient']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="telephoneClient">Téléphone</label> <!-- étiquette du champ -->
                <input type="tel" id="telephoneClient" name="telephoneClient" value="<?php echo e($commande['telephoneClient']); ?>" placeholder="20 123 456" data-rules="required|phone"> <!-- champ de saisie (tel) -->
                <?php echo erreurChamp('telephoneClient', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo isset($erreurs['ville']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="ville">Ville</label> <!-- étiquette du champ -->
                <select id="ville" name="ville" data-rules="required"> <!-- liste déroulante -->
                    <option value="">-- Choisir --</option> <!-- choix de la liste -->
                    <?php foreach ($villes as $v): ?> <!-- boucle : un passage par élément de $villes -->
                        <option <?php echo $commande['ville'] === $v ? 'selected' : ''; ?>><?php echo e($v); ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php echo erreurChamp('ville', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-group <?php echo isset($erreurs['adresseLivraison']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
            <label for="adresseLivraison">Adresse de livraison</label> <!-- étiquette du champ -->
            <input type="text" id="adresseLivraison" name="adresseLivraison" value="<?php echo e($commande['adresseLivraison']); ?>" data-rules="required|min:5|max:255"> <!-- champ de saisie (text) -->
            <?php echo erreurChamp('adresseLivraison', $erreurs); ?> <!-- valeur affichée par PHP -->
        </div>

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['modePaiement']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="modePaiement">Paiement</label> <!-- étiquette du champ -->
                <select id="modePaiement" name="modePaiement" data-rules="required"> <!-- liste déroulante -->
                    <?php foreach ($modes as $m): ?> <!-- boucle : un passage par élément de $modes -->
                        <option <?php echo $commande['modePaiement'] === $m ? 'selected' : ''; ?>><?php echo e($m); ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php echo erreurChamp('modePaiement', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
            <?php if (!$modeEdition): ?> <!-- affiché seulement si la condition est vraie -->
                <!-- le statut se choisit à la création ; ensuite il a son propre bouton (règles de stock) -->
                <div class="form-group <?php echo isset($erreurs['statutCommande']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                    <label for="statutCommande">Statut</label> <!-- étiquette du champ -->
                    <select id="statutCommande" name="statutCommande" data-rules="required"> <!-- liste déroulante -->
                        <?php foreach ($statuts as $s): ?>
                            <?php if ($s === 'Annulée') continue; ?> <!-- on ne crée pas une commande déjà annulée -->
                            <option <?php echo $commande['statutCommande'] === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                        <?php endforeach; ?> <!-- fin de la boucle -->
                    </select>
                    <?php echo erreurChamp('statutCommande', $erreurs); ?> <!-- valeur affichée par PHP -->
                </div>
            <?php endif; ?> <!-- fin de la condition -->
        </div>

        <div class="form-actions"> <!-- bloc « form-actions » -->
            <button type="submit" class="btn btn-primary"><?php echo icon('check', 16); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Créer la commande'; ?></button> <!-- bouton d'envoi -->
            <a href="<?php echo url('commandes'); ?>" class="btn btn-ghost">Annuler</a> <!-- lien -->
        </div>
    </form> <!-- fin de form -->
</section> <!-- fin de section -->
