<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\OnePieceCardGame\Deck\Build\State\OnePieceDeckChecklist;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckVerdict;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * The two composition KPI of the deck analysis — one-piece E3/2.7, documented in
 * `document/deck-analyse/kpi-composition.md`. No probability: counts of copies, and the legality as it already is.
 *
 * - `composition` is PURE: a population in, tables of copies out (category 2.2, colour 2.3, type 2.4, attribute 2.5,
 *   printed keyword 4.1.2, power by cost 2.6 and 2.7), the Leader and the deck size. A multicoloured card counts in
 *   each of its colours (2.3.5) and of its attributes (2.5.4). Category, keyword and type are the dimensions of
 *   {@see OnePiecePopulationGroups}, so this KPI never reads a group another KPI would read differently.
 * - `legality` is NOT pure, and says so: it hands the deck to {@see OnePieceDeckLegality} — whose format line reads
 *   the database — and its checklist to {@see OnePieceDeckVerdict}, then copies both as they are, recomputing no
 *   check. It takes the `Deck` because the checklist is a function of the deck's rows, not of the population; the
 *   format is `null`, the only answer a format-less analysis can ask for (the `Card::$banned` fallback). The card
 *   ids a check accuses are written as CARD NUMBERS ({@see OnePieceDeckChecklist::numbers()}): a database id changes
 *   from one base to another.
 *
 * Keys sorted, numbers unrounded, no key for an absent value in a table.
 */
final readonly class OnePieceCompositionKpi
{
    public function __construct(
        private OnePiecePopulationGroups $groups,
        private OnePieceDeckLegality $legality,
        private OnePieceDeckVerdict $verdict,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function payloads(Deck $deck, OnePiecePopulation $population): array
    {
        return [
            'composition' => $this->composition($population),
            'legality' => $this->legality($deck),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function composition(OnePiecePopulation $population): array
    {
        $groups = $this->groups->of($population);
        $leaderColors = self::colorValues($population->leader->getColors());
        $byColor = [];
        $byAttribute = [];
        $offLeaderColor = 0;
        foreach ($population->cards as $card) {
            $colors = self::colorValues($card->colors);
            foreach ($colors as $color) {
                $byColor[$color] = ($byColor[$color] ?? 0) + $card->copies;
            }
            if (array_intersect($colors, $leaderColors) === []) {
                $offLeaderColor += $card->copies;
            }
            foreach (array_unique(array_map(static fn (OnePieceAttribute $a): string => $a->value, $card->attributes)) as $attribute) {
                $byAttribute[$attribute] = ($byAttribute[$attribute] ?? 0) + $card->copies;
            }
        }
        ksort($byColor, \SORT_STRING);
        ksort($byAttribute, \SORT_STRING);

        return [
            'by_attribute' => $byAttribute,
            'by_category' => self::dimension($groups, 'category'),
            'by_color' => $byColor,
            'by_keyword' => self::dimension($groups, 'keyword'),
            'by_type' => self::dimension($groups, 'type'),
            'deck_size' => $population->size(),
            'leader' => self::leader($population->leader, $population->life, $leaderColors),
            'off_leader_color_copies' => $offLeaderColor,
            'power_by_cost' => self::powerByCost($population),
        ];
    }

    /**
     * The checklist of {@see OnePieceDeckLegality} and its verdict, each line with its rule, copied as they are.
     *
     * @return array<string, mixed>
     */
    public function legality(Deck $deck): array
    {
        $sections = self::sections($deck);
        $checks = array_values($this->legality->checks($deck, $sections));
        $verdict = $this->verdict->of($checks);
        $numberOf = self::numberOf($sections);

        return [
            'checks' => array_map(static fn (LegalityCheck $check): array => [
                'actual' => $check->actual,
                'culprits' => OnePieceDeckChecklist::numbers($check->cardIds, $numberOf),
                'expected' => $check->expected,
                'label' => $check->label,
                'rule' => $check->rule,
                'status' => $check->status,
                'subject' => $check->subject,
            ], $checks),
            'verdict' => [
                'culprits' => OnePieceDeckChecklist::numbers($verdict->culpritCardIds, $numberOf),
                'failing_count' => $verdict->failingCount,
                'failing_subjects' => $verdict->failingSubjects,
                'label' => $verdict->label(),
                'open_count' => $verdict->openCount,
                'state' => $verdict->state->value,
            ],
        ];
    }

    /**
     * The groups of one dimension of {@see OnePiecePopulationGroups}, the prefix removed, in the groups' order.
     *
     * @param array<string, int> $groups
     *
     * @return array<string, int>
     */
    private static function dimension(array $groups, string $dimension): array
    {
        $prefix = $dimension . ':';
        $table = [];
        foreach ($groups as $key => $copies) {
            if (str_starts_with((string) $key, $prefix)) {
                $table[substr((string) $key, \strlen($prefix))] = $copies;
            }
        }

        return $table;
    }

    /**
     * Per printed cost, the Characters' copies and their printed power — min, max, mean weighted by copies — over
     * those that print one; those that print none are `without_power`, and min/max/mean are `null` when none does.
     *
     * @return array<int, array<string, float|int|null>> keyed by cost, which JSON writes as a string
     */
    private static function powerByCost(OnePiecePopulation $population): array
    {
        $rows = [];
        foreach ($population->cards as $card) {
            if ($card->category !== OnePieceCardCategory::Character || $card->cost === null) {
                continue;
            }
            $row = $rows[$card->cost] ?? ['copies' => 0, 'powered' => 0, 'sum' => 0, 'powers' => []];
            $row['copies'] += $card->copies;
            if ($card->power !== null) {
                $row['powered'] += $card->copies;
                $row['sum'] += $card->power * $card->copies;
                $row['powers'][] = $card->power;
            }
            $rows[$card->cost] = $row;
        }
        ksort($rows, \SORT_NUMERIC);

        $table = [];
        foreach ($rows as $cost => $row) {
            $powered = $row['powers'] !== [];
            $table[$cost] = [
                'copies' => $row['copies'],
                'max' => $powered ? max($row['powers']) : null,
                'mean' => $powered ? (float) $row['sum'] / $row['powered'] : null,
                'min' => $powered ? min($row['powers']) : null,
                'without_power' => $row['copies'] - $row['powered'],
            ];
        }

        return $table;
    }

    /**
     * @param list<string> $colors
     *
     * @return array<string, mixed>
     */
    private static function leader(CardOnePiece $leader, int $life, array $colors): array
    {
        return [
            'colors' => $colors,
            'life' => $life,
            'number' => (string) $leader->getCardNumber(),
            'power' => $leader->getPower(),
        ];
    }

    /**
     * @param list<OnePieceColor> $colors
     *
     * @return list<string> the stable values, once each, sorted
     */
    private static function colorValues(array $colors): array
    {
        $values = array_values(array_unique(array_map(static fn (OnePieceColor $c): string => $c->value, $colors)));
        sort($values, \SORT_STRING);

        return $values;
    }

    /**
     * The deck's rows by section, read from the entity as {@see OnePieceDeckPopulation} reads them: analysis and
     * legality judge the same rows.
     *
     * @return array<string, DeckCard[]>
     */
    private static function sections(Deck $deck): array
    {
        $sections = [];
        foreach ($deck->getDeckCards() as $line) {
            $sections[(string) $line->getSection()][] = $line;
        }

        return $sections;
    }

    /**
     * @param array<string, DeckCard[]> $sections
     *
     * @return array<int, string> card id → card number, for every One Piece row of the deck
     */
    private static function numberOf(array $sections): array
    {
        $numberOf = [];
        foreach ($sections as $rows) {
            foreach ($rows as $row) {
                $card = $row->getCard();
                if ($card instanceof CardOnePiece && $card->getId() !== null) {
                    $numberOf[$card->getId()] = (string) $card->getCardNumber();
                }
            }
        }

        return $numberOf;
    }
}
