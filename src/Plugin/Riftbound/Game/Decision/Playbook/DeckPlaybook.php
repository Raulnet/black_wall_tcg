<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use InvalidArgumentException;

/**
 * What one deck declares about itself: **its plan, and how it opens in each situation it foresaw.**
 *
 * A deck declares its own plan so that whoever pilots it — a player or the AI — can make the
 * decisions that plan implies. It does **not** let anyone read another deck's plan: see
 * `PlaybookEntry`'s note on `against`. A playbook is written from the inside.
 *
 * <a id="sideboard"></a>
 * **Known and deliberately not modelled: the sideboard changes the plan.** A list can transform
 * between games — the same 40 cards plus a sideboard is a different deck in game two, and its
 * declared plan with it. The machinery to say so is not here, because the analysis layer already
 * treats a sideboard substitution as producing a *different composition*
 * (`RiftboundSideboardSubstitution`), and a playbook per post-board configuration is a second
 * playbook rather than a field on this one. Recorded so the omission is a decision rather than an
 * oversight.
 */
final readonly class DeckPlaybook
{
    /** @var list<PlaybookEntry> sorted most specific first, so resolution is a first match */
    public array $entries;

    /**
     * @param string              $deckName the list this plan belongs to
     * @param DeckPlan|null       $plan     what this deck does to win. **Null is the aveu**
     *                                      {@see DeckPlan::UNDERIVED}: a derived playbook founds
     *                                      no archetype, and null is what a reader cannot mistake
     *                                      for one. It stays a distinct question from the entries
     *                                      — those describe how the deck opens, and they are
     *                                      derived even when the archetype is not
     * @param list<PlaybookEntry> $entries
     * @param string|null         $version  **which derivation produced this plan** — the
     *                                      `derivedFrom.contentFingerprint` the writer stamps, and
     *                                      the one thing a played match cites to prove *which*
     *                                      plan it followed (`.agent/roadmap.md`, « Le cycle du
     *                                      plan » : un plan dérivé bouge quand l'étude bouge).
     *                                      **Not `list.fingerprint`**, which identifies the deck
     *                                      list that was analysed — four plans have already moved
     *                                      under unchanged lists. Null for a playbook written
     *                                      before the field existed: unknown, never "unversioned"
     */
    public function __construct(
        public string $deckName,
        public ?DeckPlan $plan,
        array $entries,
        public ?string $version = null,
    ) {
        if ($entries === []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook of "%s" has no entry, so it says nothing about any opening hand.',
                $deckName,
            ));
        }

        $seen = [];
        foreach ($entries as $entry) {
            // Two entries on the same pair of axes are a contradiction, not a preference: both
            // match, and whichever won would depend on the order they were typed in. Refused
            // here so a playbook means one thing.
            $key = ($entry->against?->label() ?? '*') . '|' . ($entry->onThePlay === null ? '*' : ($entry->onThePlay ? '1' : '0'));
            if (isset($seen[$key])) {
                throw new InvalidArgumentException(sprintf(
                    'Playbook of "%s" declares two entries for the same situation (%s): "%s" and "%s".',
                    $deckName,
                    $key,
                    $seen[$key],
                    $entry->name,
                ));
            }
            $seen[$key] = $entry->name;
        }

        usort($entries, static fn (PlaybookEntry $a, PlaybookEntry $b): int => $b->specificity() <=> $a->specificity());
        $this->entries = $entries;
    }

    /**
     * The entry that applies, most specific first, or null when the playbook foresaw nothing for
     * this situation.
     *
     * Null rather than a fallback invented here: "this deck has no plan written for being on the
     * draw against a combo" is a real answer and the one a report should print. Silently handing
     * back the catch-all would make an unwritten cell indistinguishable from a written one.
     *
     * @param DeckPlan|null $opponentPlan what the caller **believes** it faces — see
     *                                    `PlaybookEntry`'s note; never read from the opponent
     */
    public function entryFor(?DeckPlan $opponentPlan, bool $onThePlay): ?PlaybookEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->matches($opponentPlan, $onThePlay)) {
                return $entry;
            }
        }

        return null;
    }

    /** Every situation this playbook actually wrote something for — what a coverage report reads. */
    public function declaredSituations(): int
    {
        return count($this->entries);
    }
}
