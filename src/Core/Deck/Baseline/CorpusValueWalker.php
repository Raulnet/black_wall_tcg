<?php

declare(strict_types=1);

namespace App\Core\Deck\Baseline;

use App\Core\Deck\Analysis\DeckAnalyseResult;

/**
 * Flattens an analysis into the numeric values that **ask the same question of every deck**.
 *
 * This is the only place that decides what a corpus baseline may distribute over, and the
 * decision is a filter rather than a list: a hand-written registry of comparable fields would
 * be a second copy of the payload shapes, and a second copy drifts — the same reasoning that
 * made `RiftboundDocumentedValueReader` read the documents instead of a registry beside them.
 *
 * Four rules, each of which removes something that is **not** a field of the payload:
 *
 * 1. **`cards` and `parameters` are not KPI.** `DeckAnalyseResult` says so itself: the first
 *    is the composition the numbers were computed on, the second the assumptions they were
 *    computed with. A quartile over `consistencyThreshold` distributes an input over decks
 *    that were all handed the same one.
 * 2. **A key that names a card is not a field.** `floodRisk.ogn-XXX-042` is a fact about one
 *    card, and the deck next to it does not play that card — there is no distribution, only
 *    twenty unrelated single observations. The card ids are not guessed from their shape: the
 *    result carries its own composition snapshot, so the walker asks *that deck* which keys
 *    are its cards.
 * 3. **A position in a list is not a name.** `legality.checks.3.actual` is the fourth line of
 *    a list whose order is an implementation detail; the moment a constraint is inserted, the
 *    distribution silently starts describing a different constraint. Keys of a *map* survive,
 *    including numeric ones — `byTurn.4`, `byCost.2`, `byPower.1` name a turn, a cost and a
 *    Power requirement, and those mean the same thing in every deck.
 * 4. **Only `int` and `float` are measured**, plus `null`, which is counted separately rather
 *    than dropped. `null` is an answer — `exhaustionTurn` is null on all twenty decks of the
 *    corpus, and "no deck exhausts inside the window" is exactly the kind of thing a baseline
 *    exists to say. Booleans and strings have no quartile and are skipped in silence.
 *
 * `$payloads` — the KPI of a game that does not write the named fields — is walked entry by
 * entry, each under its own identifier, by the same four rules (`kpi()`).
 *
 * On the Riftbound corpus this takes 31 627 raw numeric paths down to 680, and the 30 947 it
 * drops are almost entirely rule 2.
 */
final class CorpusValueWalker
{
    /**
     * The two payloads of `DeckAnalyseResult` that are not KPI, named by the DTO itself.
     * They are excluded by name because that is what they are — not by any property a filter
     * could detect.
     */
    private const NOT_KPI = ['cards', 'parameters'];

    /** The map of a second game's KPI, walked entry by entry rather than as one payload. */
    private const PAYLOADS = 'payloads';

    /**
     * Every comparable value of one analysis, keyed by dotted path.
     *
     * `null` values are kept: the caller needs "measured, and undefined for this deck" to be
     * distinguishable from "this path does not exist here", and only a present key says the
     * first.
     *
     * @return array<string, float|null>
     */
    public function values(DeckAnalyseResult $result): array
    {
        $cardKeys = $this->cardKeys($result);

        $values = [];
        foreach ($this->kpi($result) as $payload => $node) {
            if (!\is_array($node) || \in_array($payload, self::NOT_KPI, true)) {
                continue;
            }

            $this->walk($node, $payload, $cardKeys, $values);
        }

        ksort($values);

        return $values;
    }

    /**
     * Every payload of the analysis under the name it is distributed by: the named fields
     * under their property name, then each entry of `$payloads` under its own KPI identifier.
     *
     * `$payloads` is not a KPI but a map of them — walking it as one would prefix every path of
     * a second game with `payloads.`, a name no KPI has. An entry is therefore a payload in its
     * own right, held to the same four rules: an entry called `cards` or `parameters` is still
     * rule 1, and its card keys are still those of the deck's snapshot (ADR 0205).
     *
     * @return array<string, mixed>
     */
    private function kpi(DeckAnalyseResult $result): array
    {
        $named = get_object_vars($result);
        unset($named[self::PAYLOADS]);

        $kpi = $named;
        foreach ($result->payloads as $identifier => $payload) {
            $kpi[(string) $identifier] = $payload;
        }

        return $kpi;
    }

    /**
     * @param array<mixed>              $node
     * @param array<string, true>       $cardKeys
     * @param array<string, float|null> $values
     */
    private function walk(array $node, string $prefix, array $cardKeys, array &$values): void
    {
        // Rule 3, applied to the container rather than the key: what makes an index
        // meaningless is that it is a position, and only the array knows that.
        if (array_is_list($node)) {
            return;
        }

        foreach ($node as $key => $value) {
            if (isset($cardKeys[(string) $key])) {
                continue;
            }

            $path = $prefix . '.' . $key;
            if (\is_array($value)) {
                $this->walk($value, $path, $cardKeys, $values);

                continue;
            }

            if (\is_int($value) || \is_float($value)) {
                $values[$path] = (float) $value;
            } elseif ($value === null) {
                $values[$path] = null;
            }
        }
    }

    /**
     * The origin ids this deck plays, in every section, as a lookup.
     *
     * Reading them off the analysis rather than off the card table is deliberate: the walker
     * stays a pure function of what it is given, so a test can hand it a hand-built result and
     * get the same answer the corpus sweep would. It also means the snapshot is the authority
     * on what a card id looks like in this game — the Core never has to know.
     *
     * @return array<string, true>
     */
    private function cardKeys(DeckAnalyseResult $result): array
    {
        $keys = [];
        foreach ($result->cards as $section) {
            if (!\is_array($section)) {
                continue;
            }

            foreach (array_keys($section) as $originId) {
                $keys[(string) $originId] = true;
            }
        }

        return $keys;
    }
}
