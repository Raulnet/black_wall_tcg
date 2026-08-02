<?php

declare(strict_types=1);

namespace App\Core\Rule\Query;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\GameRuleText;
use App\Repository\GameRuleRepository;

/**
 * Builds the `RulePoint` of one rule.
 *
 * A service and not a controller method because §12.6 renders the same object in two
 * containers — a full page reached by URL, and the side panel a deck opens without leaving
 * itself. The panel is the default from the deck view on purpose: the rule comes to the
 * screen you are working on, not the other way round. Two assemblers would drift, and the
 * one that drifts is always the one nobody is looking at.
 */
final class RulePointFactory
{
    public function __construct(
        private readonly GameRuleRepository $ruleRepository,
    ) {
    }

    public function create(
        Game $game,
        GameRule $rule,
        string $locale = GameRuleText::DEFAULT_LOCALE,
    ): RulePoint {
        $neighbours = $this->ruleRepository->findNeighbours($game, $rule, $locale);
        $related = $this->ruleRepository->findByIndexes(
            $game,
            array_merge($rule->getOutgoingRefs(), $rule->getIncomingRefs()),
            $locale,
        );

        return new RulePoint(
            rule: $rule,
            ancestors: $this->ruleRepository->findAncestors($game, $rule, $locale),
            children: $this->ruleRepository->findChildren($game, (string) $rule->getRuleIndex(), $locale),
            cites: $this->pick($related, $rule->getOutgoingRefs()),
            citedBy: $this->pick($related, $rule->getIncomingRefs()),
            previous: $neighbours['previous'],
            next: $neighbours['next'],
            locale: $locale,
        );
    }

    /**
     * The headings above a rule — its part and its section, in that order.
     *
     * Separate from `create()` because a heading *is* one of these: asking for the part and
     * section of section 101 would return section 101 itself, and the breadcrumb would
     * repeat the page it is on.
     *
     * @return GameRule[]
     */
    public function headings(Game $game, GameRule $rule, string $locale): array
    {
        $indexes = array_values(array_filter([$rule->getPartIndex(), $rule->getSectionIndex()]));
        $headings = $this->ruleRepository->findByIndexes($game, $indexes, $locale);

        return $this->pick($headings, $indexes);
    }

    /**
     * Reorders a lookup back into the order the indexes were given, dropping the ones that
     * resolved to nothing.
     *
     * The order matters twice: cross-references read in the order the sentence cites them,
     * and the breadcrumb reads outermost first. A hash lookup has neither.
     *
     * @param array<string, GameRule> $pool
     * @param list<string> $indexes
     * @return GameRule[]
     */
    private function pick(array $pool, array $indexes): array
    {
        $picked = [];
        foreach ($indexes as $index) {
            if (isset($pool[$index])) {
                $picked[] = $pool[$index];
            }
        }

        return $picked;
    }
}
