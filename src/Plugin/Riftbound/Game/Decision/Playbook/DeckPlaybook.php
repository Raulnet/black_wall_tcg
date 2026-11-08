<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use InvalidArgumentException;

/**
 * What one deck declares about itself: **its plan, and how it opens in each situation it foresaw.**
 *
 * A deck declares its own plan so that whoever pilots it — a player or the AI — can make the
 * decisions that plan implies. It does **not** let anyone read another deck's plan: see
 * `PlaybookEntry` `#hypothese`. A playbook is written from the inside.
 *
 * <a id="v2"></a>
 * **Two format versions** (`Playbook.schema.json`, task E2/1.11). A v2 playbook adds the Plays it
 * references, pinned by version ({@see PlayReference}), and the seven deck values the decision
 * reads ({@see DeckValues}) — all avowals in E2 (⚖️ E2-7). A playbook built as before is a v1:
 * `formatVersion = 1`, no Play, and the seven values `unavailable` / `format_v1`, **by the
 * defaults of the constructor**, so that no existing construction site changes.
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
    public const FORMAT_V1 = 1;

    public const FORMAT_V2 = 2;

    /** @var list<PlaybookEntry> sorted most specific first, so resolution is a first match */
    public array $entries;

    public DeckValues $values;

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
     * @param int                 $formatVersion the format of the file this playbook reads (1 or 2)
     * @param list<PlayReference> $plays    the Plays a v2 playbook references; always empty in v1
     * @param DeckValues|null     $values   the seven deck values; null means {@see DeckValues::fromV1()}
     */
    public function __construct(
        public string $deckName,
        public ?DeckPlan $plan,
        array $entries,
        public ?string $version = null,
        public int $formatVersion = self::FORMAT_V1,
        public array $plays = [],
        ?DeckValues $values = null,
    ) {
        self::assertFormat($deckName, $formatVersion, $plays);
        $this->values = $values ?? DeckValues::fromV1();

        if ($entries === []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook of "%s" has no entry, so it says nothing about any opening hand.',
                $deckName,
            ));
        }

        $seen = [];
        foreach ($entries as $entry) {
            // Two entries on the same side of the turn order are a contradiction, not a
            // preference: both match, and whichever won would depend on the order they were
            // typed in. Refused here so a playbook means one thing.
            $key = $entry->onThePlay === null ? '*' : ($entry->onThePlay ? 'on the play' : 'on the draw');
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
     * draw" is a real answer and the one a report should print. Silently handing back the
     * catch-all would make an unwritten cell indistinguishable from a written one.
     *
     * No opponent plan is asked any more (task E2/1.12): the plan faced is a hypothesis of the
     * Knowledge, not a key of the playbook — `PlaybookEntry` `#hypothese`.
     */
    public function entryFor(bool $onThePlay): ?PlaybookEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->matches($onThePlay)) {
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

    /**
     * Two formats exist; only a v2 references Plays, and each Play once.
     *
     * @param list<PlayReference> $plays
     */
    private static function assertFormat(string $deckName, int $formatVersion, array $plays): void
    {
        if ($formatVersion !== self::FORMAT_V1 && $formatVersion !== self::FORMAT_V2) {
            throw new InvalidArgumentException(sprintf(
                'Playbook of "%s" declares format version %d: only 1 and 2 exist.',
                $deckName,
                $formatVersion,
            ));
        }
        if ($formatVersion === self::FORMAT_V1 && $plays !== []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook of "%s" is a v1 and references Plays: only a v2 does.',
                $deckName,
            ));
        }
        $pinned = [];
        foreach ($plays as $play) {
            // One Play pinned twice is two versions or two roles for one plan, and nothing says
            // which one the decision would read (task E2/1.11, « laissé à la 1.12 »).
            if (isset($pinned[$play->id])) {
                throw new InvalidArgumentException(sprintf(
                    'Playbook of "%s" references the Play "%s" twice.',
                    $deckName,
                    $play->id,
                ));
            }
            $pinned[$play->id] = true;
        }
    }
}
