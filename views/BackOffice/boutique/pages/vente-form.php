<?php
// Formulaire d'ajout / de modification d'une vente.
// Variables : $vente, $erreurs, $modeEdition, $commandes, $produits, $statuts
$action = $modeEdition ? url('vente-modifier', ['id' => $vente['idVente']]) : url('vente-ajouter'); // adresse d'envoi
?>
<div class="title-wrapper"> <!-- bloc « title-wrapper » -->
    <div>
        <h2><?php echo $modeEdition ? 'Modifier la vente' : 'Nouvelle vente'; ?></h2> <!-- titre de section -->
        <p class="muted"><a href="<?php echo url('ventes'); ?>">Ventes</a> / <?php echo $modeEdition ? 'V' . str_pad((string) $vente['idVente'], 3, '0', STR_PAD_LEFT) : 'Ajouter'; ?></p> <!-- texte secondaire -->
    </div>
</div>

<?php if (!$commandes): ?> <!-- affiché seulement si la condition est vraie -->
    <!-- pas de commande : on ne peut pas créer de vente (clé étrangère obligatoire) -->
    <section class="card"> <!-- section « card » -->
        <p>Il faut d'abord une commande ouverte.</p> <!-- paragraphe -->
        <a href="<?php echo url('commande-ajouter'); ?>" class="btn btn-primary">Créer une commande</a> <!-- lien -->
    </section> <!-- fin de section -->
<?php else: ?> <!-- sinon -->
<section class="card form-card"> <!-- section « card » -->
    <?php if ($erreurs): ?><div class="alert" role="alert">Merci de corriger les champs indiqués.</div><?php endif; ?> <!-- affiché seulement si la condition est vraie -->

    <!-- novalidate : contrôle JS maison (admin.js) + contrôle PHP (VenteController::validerVente) -->
    <form method="post" action="<?php echo e($action); ?>" novalidate data-validate> <!-- formulaire envoyé en POST -->
        <?php echo AuthBoutiqueController::champCsrf(); ?> <!-- jeton CSRF caché -->

        <div class="form-row"> <!-- bloc « form-row » -->
            <!-- commande (jointure) : non modifiable en édition -->
            <div class="form-group <?php echo isset($erreurs['idCommande']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="idCommande">Commande</label> <!-- étiquette du champ -->
                <select id="idCommande" name="idCommande" data-rules="required" <?php echo $modeEdition ? 'disabled' : ''; ?>> <!-- liste déroulante -->
                    <option value="">-- Choisir --</option> <!-- choix de la liste -->
                    <?php foreach ($commandes as $c): ?> <!-- boucle : un passage par élément de $commandes -->
                        <option value="<?php echo (int) $c['idCommande']; ?>" <?php echo $vente['idCommande'] == $c['idCommande'] ? 'selected' : ''; ?>><?php echo e($c['reference'] . ' · ' . $c['nomClient']); ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php if ($modeEdition): ?><input type="hidden" name="idCommande" value="<?php echo (int) $vente['idCommande']; ?>"><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                <?php echo erreurChamp('idCommande', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>

            <!-- produit : prix et vendeur viennent de la base -->
            <div class="form-group <?php echo isset($erreurs['idProduit']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="idProduit">Produit</label> <!-- étiquette du champ -->
                <select id="idProduit" name="idProduit" data-rules="required" <?php echo $modeEdition ? 'disabled' : ''; ?>> <!-- liste déroulante -->
                    <option value="">-- Choisir --</option> <!-- choix de la liste -->
                    <?php foreach ($produits as $p): ?> <!-- boucle : un passage par élément de $produits -->
                        <option value="<?php echo (int) $p['idProduit']; ?>" <?php echo $vente['idProduit'] == $p['idProduit'] ? 'selected' : ''; ?>> <!-- choix de la liste -->
                            <?php echo e($p['nom'] . ' · ' . $p['ferme'] . ' · ' . prix($p['prix']) . '/' . $p['unite'] . ' · stock ' . $p['stock']); ?> <!-- texte échappé avec e() (anti XSS) -->
                        </option>
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php if ($modeEdition): ?><input type="hidden" name="idProduit" value="<?php echo (int) $vente['idProduit']; ?>"><?php endif; ?> <!-- affiché seulement si la condition est vraie -->
                <?php echo erreurChamp('idProduit', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-row"> <!-- bloc « form-row » -->
            <div class="form-group <?php echo isset($erreurs['quantite']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="quantite">Quantité</label> <!-- étiquette du champ -->
                <input type="text" id="quantite" name="quantite" inputmode="numeric" value="<?php echo e($vente['quantite']); ?>" data-rules="required|integer"> <!-- champ de saisie (text) -->
                <?php echo erreurChamp('quantite', $erreurs); ?>
                <?php if (!isset($erreurs['quantite'])): ?>
                    <p class="helper">Le montant = quantité × prix du produit (calculé par le serveur).</p>
                <?php endif; ?> <!-- valeur affichée par PHP -->
            </div>
            <div class="form-group <?php echo isset($erreurs['statutVente']) ? 'has-error' : ''; ?>"> <!-- bloc « form-group » -->
                <label for="statutVente">Statut</label> <!-- étiquette du champ -->
                <select id="statutVente" name="statutVente" data-rules="required"> <!-- liste déroulante -->
                    <?php foreach ($statuts as $s): ?> <!-- boucle : un passage par élément de $statuts -->
                        <option <?php echo $vente['statutVente'] === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option> <!-- choix de la liste -->
                    <?php endforeach; ?> <!-- fin de la boucle -->
                </select>
                <?php echo erreurChamp('statutVente', $erreurs); ?> <!-- valeur affichée par PHP -->
            </div>
        </div>

        <div class="form-actions"> <!-- bloc « form-actions » -->
            <button type="submit" class="btn btn-primary"><?php echo icon('check', 16); ?> <?php echo $modeEdition ? 'Enregistrer' : 'Ajouter la vente'; ?></button> <!-- bouton d'envoi -->
            <a href="<?php echo url('ventes'); ?>" class="btn btn-ghost">Annuler</a> <!-- lien -->
        </div>
    </form> <!-- fin de form -->
</section> <!-- fin de section -->
<?php endif; ?> <!-- fin de la condition -->
