<?php
// =========================================================
// FactureController.php : FONCTIONNALITÉ AVANCÉE du module Vente & E-Commerce
// Génère la facture PDF d'une commande (en-tête TERRAQ, client, lignes de vente, totaux)
// Bibliothèque utilisée : FPDF (lib/fpdf), une seule classe PHP, sans Composer
// =========================================================
require_once __DIR__ . '/../../lib/fpdf/fpdf.php';                    // la classe FPDF
require_once __DIR__ . '/ECommerceController.php';                    // pour relire la commande et ses ventes

// ---------------------------------------------------------
// FacturePDF HÉRITE de FPDF (POO : extends)
// On redéfinit Header() et Footer() : FPDF les appelle tout seul à chaque page
// ---------------------------------------------------------
class FacturePDF extends FPDF
{
    private $reference;                                               // référence affichée en haut de chaque page
    private $annulee;                                                 // true = on imprime « ANNULÉE » en filigrane

    public function __construct($reference, $annulee)
    {
        parent::__construct('P', 'mm', 'A4');                         // constructeur du parent : portrait, millimètres, A4
        $this->reference = $reference;                                // on garde la référence
        $this->annulee = $annulee;                                    // et l'état de la commande
        $this->SetMargins(15, 15, 15);                                // marges gauche, haut, droite
        $this->SetAutoPageBreak(true, 25);                            // nouvelle page automatique avant le pied de page
    }

    // FPDF ne connaît que l'encodage Windows-1252 : on convertit le texte UTF-8 (accents)
    public static function txt($texte)
    {
        return iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $texte);
    }

    // En-tête de chaque page (méthode redéfinie)
    public function Header()
    {
        $this->SetFillColor(30, 58, 43);                              // vert TERRAQ #1E3A2B
        $this->Rect(0, 0, 210, 28, 'F');                              // bandeau plein en haut
        $this->SetTextColor(255, 255, 255);                           // texte blanc
        $this->SetFont('Helvetica', 'B', 20);                         // gras, taille 20
        $this->SetXY(15, 8);
        $this->Cell(100, 10, 'TERRAQ', 0, 0);                         // nom de la plateforme
        $this->SetFont('Helvetica', '', 10);
        $this->SetXY(15, 17);
        $this->Cell(100, 5, self::txt('Le marché paysan en ligne'), 0, 0);
        $this->SetFont('Helvetica', 'B', 14);
        $this->SetXY(110, 9);
        $this->Cell(85, 8, 'FACTURE', 0, 2, 'R');                     // titre à droite
        $this->SetFont('Helvetica', '', 10);
        $this->Cell(85, 5, self::txt('N° ' . $this->reference), 0, 0, 'R');

        if ($this->annulee) {                                         // règle : une commande annulée reste lisible mais marquée
            $this->SetTextColor(220, 80, 70);                         // rouge
            $this->SetFont('Helvetica', 'B', 48);
            $this->SetXY(15, 205);                                    // dans la partie vide de la page
            $this->Cell(180, 20, self::txt('ANNULÉE'), 0, 0, 'C');    // gros texte au milieu de la page
        }
        $this->SetTextColor(28, 31, 28);                              // retour au texte foncé
        $this->SetY(36);                                              // le contenu commence sous le bandeau
    }

    // Pied de page de chaque page (méthode redéfinie)
    public function Footer()
    {
        $this->SetY(-18);                                             // 18 mm avant le bas de la page
        $this->SetDrawColor(226, 236, 228);
        $this->Line(15, $this->GetY(), 195, $this->GetY());           // fine ligne de séparation
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(95, 102, 93);                             // gris
        $this->Cell(120, 8, self::txt('TERRAQ · Projet Technologies Web · Esprit School of Engineering'), 0, 0);
        $this->Cell(60, 8, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'R'); // {nb} = nombre total de pages
    }
}

// ---------------------------------------------------------
// FactureController : prépare les données et construit le PDF
// ---------------------------------------------------------
class FactureController
{
    private $ecommerceC;                                              // contrôleur des commandes

    public function __construct()
    {
        $this->ecommerceC = new ECommerceController();                // on réutilise les requêtes existantes
    }

    // Règle d'accès côté client : la facture n'est donnée qu'au propriétaire de la commande
    public function commandePourClient($reference, $email)
    {
        $c = $this->ecommerceC->getCommande($reference);              // commande par référence
        if (!$c || $email === '' || strcasecmp($c['emailClient'], $email) !== 0) {
            return false;                                             // pas trouvée ou pas à ce client
        }
        return $c;  // la commande
    }

    // Construit le PDF d'une commande et l'envoie au navigateur
    // $telecharger = true : « Enregistrer sous » ; false : ouverture dans l'onglet
    public function envoyer(array $c, $telecharger = false)
    {
        $lignes = $this->ecommerceC->lignesCommande($c['idCommande']); // jointure vente -> produit -> vendeur
        $pdf = new FacturePDF($c['reference'], $c['statutCommande'] === 'Annulée');
        $pdf->AliasNbPages();                                         // active {nb} dans le pied de page
        $pdf->SetTitle('Facture ' . $c['reference'], true);           // titre du document (métadonnées)
        $pdf->SetAuthor('TERRAQ', true);
        $pdf->AddPage();                                              // première page (appelle Header())

        $this->blocInfos($pdf, $c);                                   // client + infos de commande
        $this->tableauLignes($pdf, $lignes);                          // une ligne par vente
        $this->blocTotaux($pdf, $c);                                  // sous-total, livraison, total

        $nomFichier = 'facture-' . $c['reference'] . '.pdf';         // ex : facture-TQ-1002.pdf
        $pdf->Output($telecharger ? 'D' : 'I', $nomFichier);          // D = download, I = inline
        exit;                                                         // rien d'autre ne doit suivre le PDF
    }

    // Deux colonnes : « Facturé à » et « Commande »
    private function blocInfos(FacturePDF $pdf, array $c)
    {
        $y = $pdf->GetY();
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(181, 118, 58);                             // caramel
        $pdf->Cell(90, 6, self::t('FACTURÉ À'), 0, 2);
        $pdf->SetTextColor(28, 31, 28);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(90, 6, self::t($c['nomClient']), 0, 2);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(90, 5, self::t($c['adresseLivraison']), 0, 2);
        $pdf->Cell(90, 5, self::t($c['ville'] . ', Tunisie'), 0, 2);
        $pdf->Cell(90, 5, self::t($c['emailClient']), 0, 2);
        $pdf->Cell(90, 5, self::t('Tél. ' . $c['telephoneClient']), 0, 2);

        $pdf->SetXY(110, $y);                                         // colonne de droite, même hauteur
        $infos = [
            'Date'      => date('d/m/Y H:i', strtotime($c['dateCommande'])),
            'Statut'    => $c['statutCommande'],
            'Paiement'  => $c['modePaiement'],
            'Référence' => $c['reference'],
        ];
        foreach ($infos as $libelle => $valeur) {                    // une ligne « libellé : valeur »
            $pdf->SetX(110);
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(95, 102, 93);
            $pdf->Cell(30, 6, self::t($libelle), 0, 0);
            $pdf->SetTextColor(28, 31, 28);
            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->Cell(55, 6, self::t($valeur), 0, 1, 'R');
        }
        $pdf->SetY(max($pdf->GetY(), $y + 38) + 6);                   // on descend sous le plus long des deux blocs
    }

    // Tableau des produits : en-tête vert, lignes alternées
    private function tableauLignes(FacturePDF $pdf, array $lignes)
    {
        $col = [70, 45, 20, 22, 23];                                  // largeurs : produit, ferme, qté, prix, montant (= 180 mm)
        $pdf->SetFillColor(30, 58, 43);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 10);
        $titres = ['Produit', 'Ferme', 'Qté', 'Prix unit.', 'Montant'];
        foreach ($titres as $i => $titre) {
            $pdf->Cell($col[$i], 9, self::t($titre), 0, 0, $i >= 2 ? 'R' : 'L', true);
        }
        $pdf->Ln();                                                   // retour à la ligne

        $pdf->SetTextColor(28, 31, 28);
        $pdf->SetFont('Helvetica', '', 10);
        foreach ($lignes as $n => $l) {                               // une ligne par vente
            $pdf->SetFillColor($n % 2 ? 255 : 243, $n % 2 ? 255 : 247, $n % 2 ? 255 : 244); // une ligne sur deux en vert très clair
            $pdf->Cell($col[0], 8, self::t($l['nom']), 0, 0, 'L', true);
            $pdf->Cell($col[1], 8, self::t($l['ferme']), 0, 0, 'L', true);
            $pdf->Cell($col[2], 8, self::t($l['quantite'] . ' ' . $l['unite']), 0, 0, 'R', true);
            $pdf->Cell($col[3], 8, self::t(self::dt($l['prixUnitaire'])), 0, 0, 'R', true);
            $pdf->Cell($col[4], 8, self::t(self::dt($l['montant'])), 0, 1, 'R', true);
        }
        if (!$lignes) {                                               // commande saisie par l'admin, encore vide
            $pdf->Cell(180, 8, self::t('Aucun produit dans cette commande.'), 0, 1, 'C');
        }
        $pdf->Ln(4);
    }

    // Totaux alignés à droite + mention de la règle de livraison
    private function blocTotaux(FacturePDF $pdf, array $c)
    {
        $lignes = [
            ['Sous-total', self::dt($c['sousTotal'])],
            ['Livraison', $c['fraisLivraison'] > 0 ? self::dt($c['fraisLivraison']) : 'Gratuite'],
        ];
        $pdf->SetFont('Helvetica', '', 10);
        foreach ($lignes as [$libelle, $valeur]) {
            $pdf->Cell(130, 7, '', 0, 0);                             // espace vide à gauche
            $pdf->Cell(25, 7, self::t($libelle), 0, 0);
            $pdf->Cell(25, 7, self::t($valeur), 0, 1, 'R');
        }
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetFillColor(246, 231, 211);                            // fond caramel clair
        $pdf->Cell(130, 10, '', 0, 0);
        $pdf->Cell(25, 10, 'TOTAL', 0, 0, 'L', true);
        $pdf->Cell(25, 10, self::t(self::dt($c['total'])), 0, 1, 'R', true);

        $pdf->Ln(8);
        $pdf->SetFont('Helvetica', 'I', 9);
        $pdf->SetTextColor(95, 102, 93);
        $pdf->MultiCell(180, 5, self::t(
            'Livraison offerte dès ' . SEUIL_LIVRAISON_GRATUITE . ' DT d\'achat (sinon ' . FRAIS_LIVRAISON . ' DT). '
            . 'Merci d\'avoir soutenu les agriculteurs tunisiens !'
        ));
    }

    // 35.5 -> « 35,50 DT » (même format que prix() dans config.php)
    private static function dt($montant)
    {
        return prix($montant);
    }

    // raccourci vers la conversion d'encodage
    private static function t($texte)
    {
        return FacturePDF::txt($texte);
    }
}
