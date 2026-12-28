<?php
/** Classement multicritère des pratiques durables adaptées à une exploitation. */
class Recommandation
{
    public const NEEDS = [
        'Eau' => 'Gestion de l’eau',
        'Sol' => 'Qualité et protection du sol',
        'Biodiversité' => 'Protection de la biodiversité',
        'Énergie' => 'Consommation d’énergie',
    ];

    private const CATALOGUE = [
        'goutte' => [
            'titre' => 'Irrigation goutte-à-goutte', 'categorie' => 'Eau',
            'description' => 'Étudier un système d’irrigation localisée adapté aux cultures.',
            'cultures' => ['oliv', 'maraich', 'arbor', 'verger', 'fruit', 'vign', 'agrum'], 'surface' => 100,
        ],
        'eau' => [
            'titre' => 'Collecte des eaux de pluie', 'categorie' => 'Eau',
            'description' => 'Évaluer les surfaces de collecte et les possibilités de stockage.',
            'cultures' => [], 'surface' => 50,
        ],
        'paillage' => [
            'titre' => 'Paillage du sol', 'categorie' => 'Sol',
            'description' => 'Prévoir une couverture du sol avec des matériaux appropriés.',
            'cultures' => ['oliv', 'maraich', 'arbor', 'verger', 'fruit', 'vign', 'agrum'], 'surface' => 50,
        ],
        'compost' => [
            'titre' => 'Compostage des résidus', 'categorie' => 'Sol',
            'description' => 'Organiser la valorisation des résidus organiques de l’exploitation.',
            'cultures' => [], 'surface' => 100,
        ],
        'rotation' => [
            'titre' => 'Rotation des cultures', 'categorie' => 'Sol',
            'description' => 'Étudier une rotation adaptée aux cultures annuelles et aux parcelles.',
            'cultures' => ['cereal', 'maraich', 'legum', 'ble', 'orge', 'mais'], 'surface' => 100,
        ],
        'haies' => [
            'titre' => 'Plantation de haies', 'categorie' => 'Biodiversité',
            'description' => 'Identifier les bordures où des haies locales peuvent être implantées.',
            'cultures' => [], 'surface' => 100,
        ],
        'lutte' => [
            'titre' => 'Réduction des pesticides', 'categorie' => 'Biodiversité',
            'description' => 'Étudier des méthodes de surveillance et de lutte intégrée avec un conseiller.',
            'cultures' => [], 'surface' => 100,
        ],
        'solaire' => [
            'titre' => "Pompe solaire d'irrigation", 'categorie' => 'Énergie',
            'description' => 'Évaluer les besoins de pompage et la faisabilité d’une alimentation solaire.',
            'cultures' => [], 'surface' => 100,
        ],
        'audit' => [
            'titre' => 'Audit énergétique', 'categorie' => 'Énergie',
            'description' => 'Recenser les équipements et identifier les principaux postes de consommation.',
            'cultures' => [], 'surface' => 100000,
        ],
    ];

    public static function practice(string $code): ?array
    {
        return self::CATALOGUE[$code] ?? null;
    }

    /** Minuscules, sans accents, un seul espace entre les mots : « Maraîchage » → « maraichage » */
    private static function normalize(string $value): string
    {
        // Table écrite à la main : iconv ne donne pas le même résultat sous Windows et sous Linux
        $value = strtr(mb_strtolower($value, 'UTF-8'), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe',
        ]);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $value));
    }

    /** Un des mots de la culture commence-t-il par un des mots-clés ? (« ble » accepte « blé dur », pas « vignoble ») */
    private static function cropMatches(string $crop, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_starts_with($crop, $keyword) || str_contains($crop, ' ' . $keyword)) return true;
        }
        return false;
    }

    public static function alreadyRegistered(string $title, array $existing): bool
    {
        $titles = array_map(fn($p) => self::normalize($p['titre']), $existing);
        return in_array(self::normalize($title), $titles, true);
    }

    public static function rank(array $farm, array $needs, array $existing): array
    {
        $titles = array_map(fn($p) => self::normalize($p['titre']), $existing);
        $crop = self::normalize($farm['type_culture'] ?? '');
        $area = (float)$farm['superficie'];
        $ranked = [];

        foreach (self::CATALOGUE as $code => $practice) {
            $need = $needs[$practice['categorie']] ?? 0;
            if ($need === 0 || in_array(self::normalize($practice['titre']), $titles, true)) continue;

            $cropPoints = 25;
            if ($practice['cultures']) {
                if ($crop !== '' && !self::cropMatches($crop, $practice['cultures'])) continue; // culture incompatible
                if ($crop === '') $cropPoints = 10;
            }
            $areaPoints = $area <= $practice['surface'] ? 15 : 5;
            $score = 12 * $need + $cropPoints + $areaPoints;
            $ranked[] = $practice + [
                'code' => $code, 'score' => $score, 'need' => $need,
                'crop_points' => $cropPoints, 'area_points' => $areaPoints,
                'priority' => $score >= 80 ? 'Élevée' : ($score >= 60 ? 'Moyenne' : 'Faible'),
            ];
        }
        usort($ranked, fn($a, $b) => ($b['score'] <=> $a['score']) ?: strcmp($a['titre'], $b['titre']));
        return array_slice($ranked, 0, 5);
    }
}
