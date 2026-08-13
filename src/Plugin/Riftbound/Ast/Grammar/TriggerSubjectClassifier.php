<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;

/**
 * Decides the `TriggerNode.subject` of `TriggerSubject` (schema 2.150) from the two
 * places a trigger clause can put the event's object: the clause's own SUBJECT, and
 * whatever words the verb left behind.
 *
 * WHAT THE LEFTOVER ACTUALLY IS. Measured, not assumed: `TriggerClauseParser` was
 * instrumented and the whole corpus regenerated, giving 491 clauses through its general
 * path. What remains after subject+verb are consumed:
 *
 *     178  (nothing)                          "When I attack", "When you conquer"
 *     128  me            + 9  this            the Play Effects of 383.4.a.1
 *      30  here          + 2  variants        the locality of 359.3.f.1
 *      13  to a battlefield                   a move destination
 *      10  a spell, 4 a unit, 2 a gear, ...   a typed object
 *       5  a friendly unit, 3 a mighty unit   a filtered object
 *       1  a card with power cost [R][R] or more   (Yordle Explorer sfd-100-221)
 *
 * NONE OF IT REACHED THE ARTIFACT, WHICH IS WHY NO REPORT SAW IT.
 * `TriggerClauseParser` does put the leftover in `_unparsedContext`, but `AstAssembler`
 * rebuilds the emitted node from four keys (`events`, `logic`, `reference`, `filters`)
 * and the field never survives. `report-unparsed` reads `_unparsedContext` in artifacts,
 * so it read zero over a corpus dropping a restriction on 300-odd triggers. Re-emitting
 * `_unparsedContext` was considered and rejected: it converts a silent loss into a loud
 * one without representing anything, and both regression guards are required to stay
 * silent. The loss is REPRESENTED where it can be and PRICED where it cannot.
 *
 * THE EMPTY LEFTOVER IS NOT THE EMPTY CASE, and getting that wrong is the trap here.
 * When nothing trails the verb, the event's object is usually the clause's own subject -
 * "When another friendly unit dies" names the dying unit as its subject, "When I attack"
 * names the attacker. Rule 383.4.c.2 and 383.4.d.2 draw exactly this line for Conquer and
 * Hold effects: a trigger carried by "Units that were present during the action" is a
 * different thing from one that merely "references the player that performed" it. So an
 * empty leftover reads the SUBJECT, and only a player-role subject ("When you conquer")
 * yields `any` - the battlefield conquered is genuinely unnamed there.
 *
 * ORDER MATTERS, AND ONLY ONE ORDER WORKS. Locality is stripped before the object is
 * read, because "a friendly unit here" is one object and one place, and letting
 * `TargetPhraseParser` swallow the place would either fail the whole phrase or silently
 * widen it - the mistake that parser's own bare-`here` skip already made once, at a
 * measured cost of 77 cards.
 *
 * THE OBJECT IS READ WITH `TargetPhraseParser` AND NOTHING ELSE. Not a second table of
 * noun phrases: `TriggerSubjectParser` learned that lesson already - it kept its own copy
 * of the object-matching logic, the copy fell behind, and real corpus runs resolved fewer
 * subjects than the validation predicted. The parser must consume the leftover ENTIRELY
 * for the result to count as `filtered`; a partial match asserts a restriction narrower
 * than the card's, which is worse than admitting ignorance.
 */
final class TriggerSubjectClassifier
{
    /**
     * "me", "this" and "I'm" as the verb's object: the source itself, 383.4.a.1's two printed
     * shapes plus the passive one `tryParsePassiveMultiVerb` reaches.
     */
    private const SELF_WORDS = ['me', 'this', "i'm", 'i'];

    /**
     * Words that name a place. Only the bare "here" is REPRESENTED (359.3.f.1); the rest are
     * recognised solely so a place is reported as an unrecorded LOCATION rather than being
     * read as part of the object phrase - "When I move TO A BATTLEFIELD" restricts where, not
     * what, and a filter built from those words would restrict the wrong thing.
     */
    private const PLACE_WORDS = ['here', 'battlefield zone', 'location', 'the play area'];

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
        private readonly ?AstDiscardJournal $journal = null,
    ) {
    }

    /**
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject as
     *        `TriggerSubjectParser` returns it - the clause's grammatical subject
     * @param list<string> $leftoverCanonical the clause's words after subject+verb, canonical
     * @param list<string> $leftoverRaw       the same span's surface words, for the journal sample
     * @return array{object: string, filter: array<string, mixed>|null, location: string}
     */
    public function classify(array $subject, array $leftoverCanonical, array $leftoverRaw): array
    {
        [$words, $location] = $this->stripLocality($leftoverCanonical);

        if ($this->namesAPlace($words)) {
            // A place this pass cannot read survives inside the span. Say so, and fall back
            // to the subject for the OBJECT rather than lose both halves at once.
            $this->journalDiscard($leftoverRaw);
            $location = TriggerSubject::LOCATION_UNRECORDED;
            $words = [];
        }

        if ($words === []) {
            return $this->fromClauseSubject($subject, $location);
        }

        if (count($words) === 1 && in_array($words[0], self::SELF_WORDS, true)) {
            return TriggerSubject::self($location);
        }

        $match = $this->targetParser->parse($words);
        if ($match !== null && $match['consumed'] === count($words)) {
            return TriggerSubject::filtered($match['target'], $location);
        }

        $costRestricted = $this->costRestrictedObject($words, $leftoverRaw);
        if ($costRestricted !== null) {
            return TriggerSubject::filtered($costRestricted, $location);
        }

        $this->journalDiscard($leftoverRaw);

        return TriggerSubject::unrecorded($location);
    }

    /**
     * "When you play a card WITH POWER COST [R][R] OR MORE" (Yordle Explorer sfd-100-221)
     * and "When you play a spell THAT COSTS [E]5 OR MORE" (ogs-021-024 and its reprint) -
     * a threshold on what the event's object cost, which `TargetPhraseParser` does not read
     * and which is the whole difference between those cards and "when you play a card".
     *
     * Deliberately narrow, and built the same way `tryParseExpensiveCardOrAbilityTrigger`
     * already builds its own threshold: a `statComparisons` entry on the object's filter,
     * `energy_cost` or `power_cost` per rule 444's two resources. The HEAD of the phrase
     * ("a spell", "a card") still goes through `TargetPhraseParser` rather than being
     * assembled here, so the emitted TargetNode cannot drift from every other one.
     *
     * The amount is read from the SURFACE symbol, never from the canonical form: the lexer
     * canonicalizes `:rb_energy_5:` to the bare word "energy" and `:rb_rune_rainbow:` to
     * "rune_any", so the canonical stream has lost the number by the time it arrives here.
     * A symbol carrying digits states its own amount; rainbow runes carry none and are
     * COUNTED instead, which is what the printed cost means - two rainbow pips are a cost
     * of two, of any domain.
     *
     * @param list<string> $canon
     * @param list<string> $raw
     * @return array<string, mixed>|null a TargetNode-shaped array
     */
    private function costRestrictedObject(array $canon, array $raw): ?array
    {
        $count = count($canon);
        if ($count < 6 || $canon[$count - 2] !== 'or' || $canon[$count - 1] !== 'more') {
            return null;
        }

        if (array_slice($canon, 2, 2) === ['that', 'costs']) {
            $stat = 'energy_cost';
            $symbolsFrom = 4;
        } elseif (array_slice($canon, 2, 3) === ['with', 'power', 'cost']) {
            $stat = 'power_cost';
            $symbolsFrom = 5;
        } else {
            return null;
        }

        $symbols = array_slice($raw, $symbolsFrom, $count - 2 - $symbolsFrom);
        if ($symbols === []) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $symbols[0]) ?? '';
        $amount = $digits !== '' ? (int) $digits : count($symbols);

        $head = $this->targetParser->parse(array_slice($canon, 0, 2));
        if ($head === null || $head['consumed'] !== 2 || !is_array($head['target']['filter'] ?? null)) {
            return null;
        }

        $target = $head['target'];
        $target['filter']['statComparisons'][] = [
            'kind' => 'comparison',
            'operator' => 'greater_than_or_equal',
            'left' => [
                'kind' => 'stat_ref', 'stat' => $stat,
                'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                'aggregation' => null,
            ],
            'right' => ['kind' => 'constant', 'amount' => $amount],
        ];

        return $target;
    }

    /**
     * The clause subject as the event's object - the reading 383.4.c.2/383.4.d.2 describe.
     * A player role is the one subject that is NOT the object: "When you conquer" says who
     * conquered, never which battlefield.
     *
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject
     * @return array{object: string, filter: array<string, mixed>|null, location: string}
     */
    private function fromClauseSubject(array $subject, string $location): array
    {
        // Delegated rather than re-implemented: the replacement-ability family asks the very
        // same question of its own `reference`, and a second copy of this rule is precisely
        // the mistake TriggerSubjectParser made against TargetPhraseParser once already.
        return TriggerSubject::fromReference($subject['value'], $location);
    }

    /**
     * @param list<string> $words
     * @return array{0: list<string>, 1: string}
     */
    private function stripLocality(array $words): array
    {
        if ($words !== [] && $words[count($words) - 1] === 'here') {
            array_pop($words);

            return [$words, TriggerSubject::LOCATION_HERE];
        }

        if (($words[0] ?? null) === 'here') {
            array_shift($words);

            return [$words, TriggerSubject::LOCATION_HERE];
        }

        return [$words, TriggerSubject::LOCATION_ANY];
    }

    /** @param list<string> $words */
    private function namesAPlace(array $words): bool
    {
        foreach ($words as $word) {
            if (in_array($word, self::PLACE_WORDS, true)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $raw */
    private function journalDiscard(array $raw): void
    {
        $this->journal?->record(
            'TriggerClauseParser::subjectRestriction',
            'the trigger clause restricts which occurrence of the event counts, and the'
            .' restriction is not represented - the trigger reads as firing on every occurrence',
            implode(' ', $raw),
        );
    }
}
