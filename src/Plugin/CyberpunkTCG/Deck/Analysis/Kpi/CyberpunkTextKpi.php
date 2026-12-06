<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;

/**
 * `effect_groups`, `verbs` and `keywords` — cyberpunk E5/2.7, `document/deck-analyse/game-model.md#texte-compile`.
 *
 * Each card is read through the facets of its CardAst compiled in memory ({@see CyberpunkAstFacets}, ADR 0584) — the
 * same facets `/cards` filters on, so a deck's count is the count the filter would give on its cards:
 *
 * - `effect_groups` — by group of `Resources/Dictionary/effect-groups.json` (ADR 0550, ADR 0590): a card is in a group
 *   when one of its verbs or effects on a keyword is a member. The groups are the vocabulary of a filter, not of the
 *   rules: no group has a rule of its own;
 * - `verbs` — by verb of `Resources/Dictionary/verbs.json`, each with the rule the dictionary gives it (`null` for a
 *   verb the rules do not define);
 * - `keywords` — by braced keyword of `Resources/Dictionary/keywords.json`, with its rule: `carried` counts the cards
 *   that carry it (ADR 0549), `named` those that name it without carrying it (`on_{keyword}`: give it, test it, react
 *   to it).
 *
 * Every row ({@see CyberpunkCopiesRow}) counts the main deck's copies and the probability of having seen one; the
 * Legends that answer are named apart. A card whose CardAst is `partial` or `unparsed` is counted for what is read
 * and named in `unread`, never ignored in silence; an `empty` card prints no text and has nothing to read.
 */
final readonly class CyberpunkTextKpi
{
    public const string EFFECT_GROUPS = 'effect_groups';
    public const string VERBS = 'verbs';
    public const string KEYWORDS = 'keywords';

    public const array ASSUMPTIONS = ['adr-0584', 'adr-0590', 'adr-0593'];

    public function __construct(
        private CyberpunkFacetDictionary $dictionary,
        private CyberpunkCopiesRow $rows = new CyberpunkCopiesRow(),
    ) {
    }

    /** @return array<string, array<mixed>> */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            self::EFFECT_GROUPS => $this->effectGroups($population),
            self::VERBS => $this->verbs($population),
            self::KEYWORDS => $this->keywords($population),
        ];
    }

    /** @return array<string, mixed> */
    public function effectGroups(CyberpunkDeckPopulation $population): array
    {
        $groups = [];
        foreach ($this->dictionary->entries(CyberpunkFacetDictionary::GROUP) as $id => $entry) {
            $members = $this->dictionary->members($id);
            $groups[$id] = ['label' => $entry['label'], 'rule' => null] + $this->rows->row(
                $population,
                static fn (CyberpunkPopulationCard $card): bool
                    => [] !== array_intersect(self::verbsOf($card), $members),
            );
        }

        return [
            'rules' => [],
            'assumptions' => self::ASSUMPTIONS,
            'vocabulary' => 'Resources/Dictionary/'.CyberpunkFacetDictionary::GROUPS_FILE,
            'population' => $population->mainSize(),
            'by_group' => $groups,
            'unread' => self::unread($population),
        ];
    }

    /** @return array<string, mixed> */
    public function verbs(CyberpunkDeckPopulation $population): array
    {
        $verbs = [];
        foreach ($this->dictionary->entries(CyberpunkFacetDictionary::VERB) as $id => $entry) {
            if (null !== CyberpunkAstFacets::keywordOf($id)) {
                continue;
            }
            $verbs[$id] = ['label' => $entry['label'], 'rule' => $entry['rule']] + $this->rows->row(
                $population,
                static fn (CyberpunkPopulationCard $card): bool => \in_array($id, self::verbsOf($card), true),
            );
        }

        return [
            'rules' => self::rulesOf($verbs),
            'assumptions' => self::ASSUMPTIONS,
            'vocabulary' => 'Resources/Dictionary/verbs.json',
            'population' => $population->mainSize(),
            'by_verb' => $verbs,
            'unread' => self::unread($population),
        ];
    }

    /** @return array<string, mixed> */
    public function keywords(CyberpunkDeckPopulation $population): array
    {
        $keywords = [];
        foreach ($this->dictionary->entries(CyberpunkFacetDictionary::KEYWORD) as $id => $entry) {
            $named = CyberpunkAstFacets::ON_KEYWORD.$id;
            $keywords[$id] = [
                'label' => $entry['label'],
                'rule' => $entry['rule'],
                'carried' => $this->rows->row(
                    $population,
                    static fn (CyberpunkPopulationCard $card): bool => \in_array($id, self::keywordsOf($card), true),
                ),
                'named' => $this->rows->row(
                    $population,
                    static fn (CyberpunkPopulationCard $card): bool => \in_array($named, self::verbsOf($card), true),
                ),
            ];
        }

        return [
            'rules' => self::rulesOf($keywords),
            'assumptions' => self::ASSUMPTIONS,
            'vocabulary' => 'Resources/Dictionary/keywords.json',
            'population' => $population->mainSize(),
            'by_keyword' => $keywords,
            'unread' => self::unread($population),
        ];
    }

    /**
     * The cards of the deck whose CardAst is not read whole (`partial`, `unparsed`, or no status), with their section.
     *
     * @return list<array{card_id: string, name: string, copies: int, section: string, status: string}>
     */
    public static function unread(CyberpunkDeckPopulation $population): array
    {
        $unread = [];
        foreach (['legends' => $population->legends, 'main' => $population->main] as $section => $cards) {
            foreach ($cards as $card) {
                if (\in_array($card->astStatus(), ['complete', 'empty'], true)) {
                    continue;
                }
                $unread[] = CyberpunkCopiesRow::card($card) + ['section' => $section, 'status' => $card->astStatus()];
            }
        }

        return $unread;
    }

    /** @return list<string> */
    private static function verbsOf(CyberpunkPopulationCard $card): array
    {
        return CyberpunkAstFacets::of($card->ast)[CyberpunkAstFacets::VERBS];
    }

    /** @return list<string> */
    private static function keywordsOf(CyberpunkPopulationCard $card): array
    {
        return CyberpunkAstFacets::of($card->ast)[CyberpunkAstFacets::KEYWORDS];
    }

    /**
     * The rules of the entries, once each, in the dictionary's order.
     *
     * @param array<string, array<string, mixed>> $entries
     *
     * @return list<string>
     */
    private static function rulesOf(array $entries): array
    {
        $rules = array_filter(array_column($entries, 'rule'), 'is_string');

        return array_values(array_unique($rules));
    }
}
