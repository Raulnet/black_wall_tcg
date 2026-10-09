<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

/**
 * Les vingt-sept KPI, tels que `document/deck-analyse/KPI_INDEX.md` les définit.
 *
 * **Rien ici ne dépend d'une analyse.** C'est la moitié statique de la page : le numéro, le
 * nom de méthode, le titre français, la question, les paramètres dont le KPI dépend, les
 * numéros de règle et le fichier de famille. Les lectures par famille n'apportent que la
 * valeur — ce qui garantit qu'une carte sans donnée reste une carte, avec sa question, au
 * lieu de disparaître.
 *
 * **Les questions sont recopiées mot pour mot de `KPI_INDEX.md`** (§12.7). Seules les marques
 * markdown ont sauté, parce que le gabarit échappe son texte ; les mots, eux, ne sont pas
 * reformulables ici. Le jour où une question change, elle change dans l'index d'abord — sinon
 * l'écran finit par répondre à une autre question que celle que le calcul a mesurée.
 *
 * **Les numéros de règle sont ceux que le modèle cite déjà**, dans `KPI_INDEX.md` ou dans les
 * docblocks de `DeckAnalyse`. Aucun n'a été déduit : un numéro plausible et faux est
 * exactement ce que `getdesign.md` §2.3 interdit, et ceux qui manquent manquent en silence
 * plutôt que d'être inventés.
 */
final class RiftboundKpiCatalog
{
    /**
     * Les sept familles, dans l'ordre d'affichage, avec **la population qu'elles tirent**.
     *
     * @var array<string, array{name: string, population: string, document: string}>
     */
    public const FAMILIES = [
        'draw' => ['name' => 'Pioche', 'population' => 'main deck seul', 'document' => 'kpi-draw.md'],
        'resources' => [
            'name' => 'Ressources',
            'population' => 'main deck × rune deck',
            'document' => 'kpi-resources.md',
        ],
        'supply' => [
            'name' => 'Auto-fourniture',
            'population' => "ce que le deck s'apporte",
            'document' => 'kpi-supply.md',
        ],
        'combo' => ['name' => 'Combo', 'population' => 'main deck, par groupes', 'document' => 'kpi-combo.md'],
        'board' => ['name' => 'Plateau', 'population' => 'unités et battlefields', 'document' => 'kpi-board.md'],
        'permission' => [
            'name' => 'Permissions',
            'population' => 'aucune pile tirée',
            'document' => 'kpi-permission.md',
        ],
        'bound' => [
            'name' => "Borne d'usage",
            'population' => "ni l'une ni l'autre — pas une probabilité",
            'document' => 'usage-bound.md',
        ],
    ];

    /**
     * @var array<int, array{
     *     method: string,
     *     family: string,
     *     title: string,
     *     question: string,
     *     params: list<string>,
     *     rules: list<string>
     * }>
     */
    private const KPI = [
        1 => [
            'method' => 'openingHand',
            'family' => 'draw',
            'title' => "Main d'ouverture",
            'question' => "P(≥1 copie dans la main d'ouverture de 4 cartes, règle 116)",
            'params' => ['openingHandSize', 'onThePlay'],
            'rules' => ['116'],
        ],
        2 => [
            'method' => 'cumulativeDraw',
            'family' => 'draw',
            'title' => 'Pioche cumulée',
            'question' => 'La même cumulée T1→T6, plus P(≥k copies) et le tour où la carte franchit le seuil',
            'params' => ['onThePlay', 'drawsPerTurn', 'extraDrawsByTurn'],
            'rules' => [],
        ],
        3 => [
            'method' => 'mulliganGain',
            'family' => 'draw',
            'title' => 'Gain du mulligan',
            'question' => 'Ce que rapporte un mulligan de 0, 1 ou 2 cartes vers une carte donnée (117)',
            'params' => ['mulliganSize'],
            'rules' => ['117'],
        ],
        4 => [
            'method' => 'runeConsistency',
            'family' => 'resources',
            'title' => 'Consistance des runes',
            'question' => "P(assez de runes d'une couleur channelées) par tour",
            'params' => ['runeSplit', 'runesPerTurn'],
            'rules' => [],
        ],
        5 => [
            'method' => 'redundancyThresholds',
            'family' => 'draw',
            'title' => 'Seuils de redondance',
            'question' => 'Le calcul inverse : combien de copies pour franchir le seuil de consistance',
            'params' => ['consistencyThreshold', 'maxCopies'],
            'rules' => [],
        ],
        6 => [
            'method' => 'comboProbabilities',
            'family' => 'combo',
            'title' => 'Probabilités de combo',
            'question' => "P(réunir ≥1 carte de chaque groupe d'une combo), par tour",
            'params' => ['combos'],
            'rules' => [],
        ],
        7 => [
            'method' => 'floodRisk',
            'family' => 'draw',
            'title' => 'Risque de noyade',
            'question' => "P(tenir plus de copies que la carte n'en peut utiliser) — les cartes mortes en main",
            'params' => ['floodThreshold'],
            'rules' => [],
        ],
        8 => [
            'method' => 'screwRisk',
            'family' => 'resources',
            'title' => 'Risque de blocage',
            'question' => 'P(aucun coup jouable) par tour',
            'params' => ['runesPerTurn', 'extraRunesByTurn'],
            'rules' => [],
        ],
        9 => [
            'method' => 'roleDensity',
            'family' => 'draw',
            'title' => 'Densité des rôles',
            'question' => 'P(≥1 carte de chaque rôle fonctionnel) par tour',
            'params' => ['roles'],
            'rules' => [],
        ],
        10 => [
            'method' => 'playability',
            'family' => 'resources',
            'title' => 'Jouabilité',
            'question' => "P(l'avoir en main et pouvoir la payer) par tour",
            'params' => ['onThePlay', 'extraRunesByTurn'],
            'rules' => ['103.4'],
        ],
        11 => [
            'method' => 'openingHandKeep',
            'family' => 'resources',
            'title' => "Main d'ouverture gardable",
            'question' => "P(la main d'ouverture soit gardable), et ce que le mulligan y gagne",
            'params' => ['openingHandSize', 'mulliganSize'],
            'rules' => ['117'],
        ],
        12 => [
            'method' => 'deckExhaustion',
            'family' => 'draw',
            'title' => 'Épuisement du deck',
            'question' => "Ce qu'il reste de la pile, et le tour où tous les autres cessent de dire vrai",
            'params' => ['turns'],
            'rules' => ['432.2'],
        ],
        13 => [
            'method' => 'drawPotential',
            'family' => 'supply',
            'title' => 'Potentiel de pioche',
            'question' => 'Combien le deck peut piocher tout seul, et à partir de quel tour',
            'params' => [],
            'rules' => [],
        ],
        14 => [
            'method' => 'costCurve',
            'family' => 'draw',
            'title' => 'Courbe de coûts',
            'question' => 'La courbe de coûts, et la composition attendue de la main',
            'params' => ['openingHandSize'],
            'rules' => [],
        ],
        15 => [
            'method' => 'domainBalance',
            'family' => 'resources',
            'title' => 'Équilibre des domaines',
            'question' => 'Les couleurs dominantes : la demande du main deck contre l\'offre du rune deck',
            'params' => ['runeSplit'],
            'rules' => [],
        ],
        16 => [
            'method' => 'runeEconomy',
            'family' => 'resources',
            'title' => 'Économie de runes',
            'question' => 'La vitesse : jusqu\'où la courbe de coûts est payable, tour par tour',
            'params' => ['runesPerTurn', 'extraRunesByTurn'],
            'rules' => [],
        ],
        17 => [
            'method' => 'powerBalance',
            'family' => 'resources',
            'title' => 'Energy contre Power',
            'question' => 'Energy contre Power — à quelle vitesse le deck consume son propre plateau',
            'params' => ['runeDeckSize'],
            'rules' => [],
        ],
        18 => [
            'method' => 'boardPressure',
            'family' => 'board',
            'title' => 'Pression de plateau',
            'question' => 'Quel corps le deck peut poser, et ce qu\'il coûte en runes',
            'params' => ['runesPerTurn'],
            'rules' => [],
        ],
        19 => [
            'method' => 'battlefieldSelection',
            'family' => 'board',
            'title' => 'Sélection des battlefields',
            'question' => 'Avec quel battlefield on jouera (loterie à un tiers, 487.5), et combien de surfaces'
                .' le deck peut mettre en jeu',
            'params' => ['battlefieldsInPlay'],
            'rules' => ['487.4', '487.5'],
        ],
        20 => [
            'method' => 'interactionSpeed',
            'family' => 'permission',
            'title' => "Vitesse d'interaction",
            'question' => 'Quand le deck peut agir, et notamment pendant le tour adverse',
            'params' => ['runesPerTurn'],
            'rules' => [],
        ],
        21 => [
            'method' => 'combatModifiers',
            'family' => 'board',
            'title' => 'Modificateurs de combat',
            'question' => "Le Might imprimé n'est pas celui qui se bat — de combien le 18 se trompe",
            'params' => [],
            'rules' => [],
        ],
        22 => [
            'method' => 'legendProfile',
            'family' => 'permission',
            'title' => 'Profil du Legend',
            'question' => "Ce que le deck a le droit de contenir, et ce qu'il a toujours sous la main",
            'params' => [],
            'rules' => [],
        ],
        23 => [
            'method' => 'removalDensity',
            'family' => 'board',
            'title' => 'Densité de removal',
            'question' => "Ce que le deck retire du plateau d'en face",
            'params' => ['runesPerTurn'],
            'rules' => [],
        ],
        24 => [
            'method' => 'tokenPressure',
            'family' => 'board',
            'title' => 'Pression des tokens',
            'question' => 'Les corps qui ne sont jamais piochés — ce que le 18 ne voit pas',
            'params' => [],
            'rules' => [],
        ],
        25 => [
            'method' => 'legality',
            'family' => 'permission',
            'title' => 'Légalité',
            'question' => "Ce que le deck n'a pas le droit de jouer",
            'params' => [],
            'rules' => [],
        ],
        26 => [
            'method' => 'pointScoring',
            'family' => 'board',
            'title' => 'Points marqués',
            'question' => "Les points marqués sans conquérir ni tenir — l'autre route vers la victoire",
            'params' => ['victoryScore'],
            'rules' => ['194.3', '471.2'],
        ],
        27 => [
            'method' => 'runePotential',
            'family' => 'supply',
            'title' => 'Potentiel de runes',
            'question' => 'Combien de ressources il ajoute à son Rune Pool, et de quelle couleur',
            'params' => [],
            'rules' => ['166.1', '168', '315.3.b'],
        ],
    ];

    /**
     * Assemble une carte : la moitié statique vient d'ici, la valeur de l'appelant.
     *
     * `$value` peut être `null` — un KPI dont l'entrée est vide garde sa carte, sa question
     * et son numéro, et affiche son absence. Le supprimer de la grille ferait croire qu'il
     * n'existe pas, alors qu'il n'a rien à mesurer.
     */
    public function card(
        int $number,
        ?string $value,
        ?string $unit = null,
        ?string $note = null,
        ?KpiSparkline $sparkline = null,
        bool $meta = false,
        bool $notInjected = false,
    ): KpiCard {
        $entry = self::KPI[$number];

        return new KpiCard(
            $number,
            $entry['method'],
            $entry['title'],
            $entry['question'],
            $value,
            $unit,
            $note,
            $sparkline,
            $entry['params'],
            $entry['rules'],
            self::FAMILIES[$entry['family']]['document'],
            $meta,
            $notInjected,
        );
    }

    /**
     * Combien de KPI la famille compte **d'après l'index**, et non d'après ce qui a pu être
     * calculé : c'est le nombre que le rail annonce, et il ne doit pas baisser parce qu'un
     * deck n'a pas de combo déclarée.
     */
    public static function countIn(string $family): int
    {
        return count(array_filter(self::KPI, static fn (array $kpi): bool => $kpi['family'] === $family));
    }
}
