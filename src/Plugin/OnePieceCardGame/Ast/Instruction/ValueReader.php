<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A modifier, and the values the text gives it without a number** (one-piece E4/2.4.2,
 * `document/ast/instruction.md#valeurs`): the `Modifier` of `CardAst.schema.json` 1.2, its `additional` flag
 * (« gains **an additional** +2000 power », `values:additional`), and the COMPUTED value (`Count`, 1.3.6) that
 * follows it (« +1000 power **for every 2 Events in your trash** », `values:for_every`).
 *
 * - **`additional`** is read only right before a modifier: « give up to 1 additional DON!! card » is not one, and is
 *   left to whoever reads it. The modifier's source then starts at the marker (« an additional +2000 power »).
 * - **The count** is a complement of an instruction that read a modifier with a printed number: the group after the
 *   marker is read by the selector parser as `{instruction}.count`. A number printed at its head (« for every **2**
 *   Events », « for every **3** of your rested DON!! cards ») is the DIVISOR — a quantity `exactly_n` with no
 *   comparator, taken off the group, whose source then starts after it —, else the divisor is 1 (« for every card in
 *   your hand »); the printed value of the modifier, its sign with it, is the MULTIPLIER. Only a SELECTION is
 *   counted: a zone, a determiner or a compared quantity (« for every 2 or more … ») is not, and nothing is read.
 *   A form of `values:card_name` right after the group (« for each of your Characters **with a different card
 *   name** ») is `Count.distinct` (schema 1.7, 2.1): the count is of the different card names, not of the cards.
 *
 * A past participle printed after the counted noun (« for every card **trashed** », E4/5.1.6) is the anaphora by
 * participle of a counted group (`ParticipleAnaphora`): the cards the earlier instruction of that verb moved.
 *
 * A count may also follow the TARGET of an instruction that read no modifier (« draw **a card for each of** … »,
 * E4/5.1.17): it is then the value of the target's quantity ({@see self::quantity()}).
 *
 * What it does not read stays the caller's: a count printed before its instruction (« For every DON!! card rested
 * this way, … »), a count with no printed group (« draw cards equal to the number of … »).
 * No word of a language is written here.
 */
final readonly class ValueReader
{
    private const ADDITIONAL = 'additional';
    private const FOR_EVERY = 'for_every';
    private const EXACTLY = 'exactly_n';
    /** The owner the indefinite article gives a target (« a card »): one card, no player named. */
    private const INDEFINITE = 'indefinite';
    /** `values:card_name` (schema 1.7): the counted cards of the same card name count once (2.1). */
    private const DISTINCT = 'card_name';
    private const CLOSING = ['and', 'if', 'then', 'duration'];
    /** The category of a DON!! card (2.2.4.3), and the state it is in once given (6.5.5.1). */
    private const DON = 'don_card';
    private const GIVEN = 'given';
    /** The comparable characteristic that counts the DON!! cards given to a card (schema 1.9). */
    private const GIVEN_DON = 'given_don';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The modifier at `$start` — an indefinite article or `additional` may open it —: the index after it and the
     * `Modifier` node (`null` when no number is printed in it), or `null` when no modifier opens there.
     *
     * @return array{int, array{modifier: string, value: int, additional: bool, source: array{text: string, start: int, end: int}}|null}|null
     */
    public function modifier(TokenSpan $stream, int $start): ?array
    {
        $at = $start;
        $additional = false;
        $marker = $this->vocabulary->match(self::ADDITIONAL, $stream, $start)
            ?? $this->vocabulary->match('indefinite', $stream, $start);
        if ($marker !== null && $this->vocabulary->match('modifier', $stream, $stream->skipSpace($marker[0])) !== null) {
            $additional = $marker[1] === self::ADDITIONAL;
            $at = $stream->skipSpace($marker[0]);
        }
        $modifier = $this->vocabulary->match('modifier', $stream, $at);
        if ($modifier === null) {
            return null;
        }
        foreach ($stream->slice($at, $modifier[0]) as $token) {
            if ($token->kind === TokenKind::Number && $token->value !== null) {
                return [$modifier[0], ['modifier' => $modifier[1], 'value' => $token->value, 'additional' => $additional,
                    'source' => $stream->source($additional ? $start : $at, $modifier[0])]];
            }
        }

        return [$modifier[0], null];
    }

    /**
     * The count at `$start` of a draft that read a modifier with a printed value: the modifier's value becomes the
     * `Count`; whether one was read.
     */
    public function count(TokenSpan $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        if (!\is_int($draft->modifier['value'] ?? null)) {
            return false;
        }
        $count = $this->computed($stream, $draft, $start, (int) $draft->modifier['value'], $id, $section);
        if ($count === null) {
            return false;
        }
        $draft->modifier['value'] = $count;

        return true;
    }

    /**
     * **A count on the QUANTITY of the target** (E4/5.1.17, `Quantity.value` a `Count`, 1.3.6): « Draw **a card for
     * each of** your {Neptunian} type Characters » — a draft with no modifier whose target is one card by the
     * indefinite article (its owner `indefinite`, no quantity printed) or a plain number (`exactly_n`, no comparator):
     * the count follows the target, its multiplier the number of cards (1 for the article), and the quantity of the
     * target becomes `exactly_n` of the count, its source the article or the number. Whether one was read.
     */
    public function quantity(TokenSpan $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        $target = $draft->target;
        if ($target === null || $draft->modifier !== null) {
            return false;
        }
        $per = $this->perCount($stream, $target);
        if ($per === null) {
            return false;
        }
        $count = $this->computed($stream, $draft, $start, $per[0], $id, $section);
        if ($count === null) {
            return false;
        }
        $target['quantity'] = ['quantity' => self::EXACTLY, 'value' => $count, 'comparator' => null,
            'implicit' => false, 'source' => $per[1]];
        $target['owner'] = $target['owner'] === self::INDEFINITE ? null : $target['owner'];
        $draft->target = $target;

        return true;
    }

    /**
     * How many cards a target counts per counted card, and the source of that number: the indefinite article (1) or a
     * plain number printed at its head; `null` for any other quantity.
     *
     * @param array<string, mixed> $target
     *
     * @return array{int, array{text: string, start: int, end: int}}|null
     */
    private function perCount(TokenSpan $stream, array $target): ?array
    {
        $quantity = $target['quantity'] ?? null;
        if ($quantity === null && ($target['owner'] ?? null) === self::INDEFINITE) {
            $at = $stream->indexOf((int) $target['source']['start']);

            return $at === null ? null : [1, $stream->source($at, $at + 1)];
        }
        $plain = \is_array($quantity) && $quantity['quantity'] === self::EXACTLY && $quantity['comparator'] === null
            && \is_int($quantity['value']) && $quantity['value'] >= 1 && $quantity['implicit'] === false;

        return $plain ? [(int) $quantity['value'], $quantity['source']] : null;
    }

    /**
     * The `Count` opened by `values:for_every` at `$start`, `$multiplier` per counted card, the draft advanced past it;
     * `null` when no count is printed there or its group is not read whole up to a closing.
     *
     * @return array<string, mixed>|null
     */
    private function computed(
        TokenSpan $stream,
        ImperativeDraft $draft,
        int $start,
        int $multiplier,
        string $id,
        string $section,
    ): ?array {
        $marker = $this->vocabulary->match(self::FOR_EVERY, $stream, $start);
        if ($marker === null) {
            return null;
        }
        $at = $stream->skipSpace($marker[0]);
        $summed = $this->summed($stream, $draft, [$start, $at], $multiplier, $id, $section);
        if ($summed !== null) {
            return $summed;
        }
        $parsed = $this->selectors->parse($stream->slice($at, $stream->count()), $id, 'count', $section, $this->language);
        $counted = $this->counted($stream, $parsed);
        if ($counted === null) {
            return null;
        }
        [$node, $divisor] = $counted;
        $end = $at + $parsed->consumed;
        $given = $divisor === 1
            ? $this->givenTo($stream, $draft, [$start, $end], [$node, $multiplier], $id, $section) : null;
        if ($given !== null) {
            return $given;
        }
        $distinct = $this->vocabulary->match(self::DISTINCT, $stream, $stream->skipSpace($end));
        if ($distinct === null && isset($node['distinct'])) {
            // The group read the form itself (schema 1.9): in a count, it says what the count makes distinct.
            [$node, $distinct] = $this->distinctOut($stream, $node, $end);
        }
        $end = $distinct === null ? $end : $distinct[0];
        if ($distinct === null && !$this->closes($stream, $stream->skipSpace($end))) {
            [$node, $end] = $this->taken($stream, $node, $end, $id, $section);
        }
        if (!$this->closes($stream, $stream->skipSpace($end))) {
            return null;
        }
        $count = ['counted' => $node, 'divisor' => $divisor, 'multiplier' => $multiplier,
            'source' => $stream->source($start, $stream->trimEnd($start, $end))];
        $draft->resolved = $draft->resolved && $parsed->isFullyResolved()
            && ($parsed->zone === null || $parsed->direction === 'location');
        if ($parsed->anaphora !== null) {
            $draft->anaphora[(string) $node['id']] = $parsed->anaphora;
        }
        $draft->last = $end;

        return $distinct === null ? $count : [...$count, 'distinct' => $distinct[1]];
    }

    /**
     * **A count of a CHARACTERISTIC, not of cards** (one-piece E4/5.1.24, schema 1.9, `Count.sum`): « +1000 power …
     * **per 1 cost on the revealed card** » — after the marker, a number, a form that names a comparable filter
     * (`characteristic`), a location and a group read whole up to a closing: the characteristic added up over the
     * cards the group designates, divided by the number, times the modifier's value. `null` when that is not what
     * follows the marker; the draft is advanced past it otherwise.
     *
     * @param array{int, int} $at where the marker starts, and where what it opens starts
     *
     * @return array<string, mixed>|null
     */
    private function summed(
        TokenSpan $stream,
        ImperativeDraft $draft,
        array $at,
        int $multiplier,
        string $id,
        string $section,
    ): ?array {
        [$start, $from] = $at;
        $number = $stream->tokens[$from] ?? null;
        $named = $number?->kind === TokenKind::Number && ($number->value ?? 0) >= 1
            ? $this->vocabulary->match('characteristic', $stream, $stream->skipSpace($from + 1)) : null;
        $on = $named === null ? null : $this->vocabulary->match('direction', $stream, $stream->skipSpace($named[0]));
        $group = $on === null ? null : $stream->skipSpace($on[0]);
        $parsed = $group === null ? null
            : $this->selectors->parse(
                $stream->slice($group, $stream->count()),
                $id,
                'count',
                $section,
                $this->language,
            );
        $end = $group === null || $parsed === null ? 0 : $group + $parsed->consumed;
        if ($parsed === null || $parsed->node === null || $parsed->reading !== SelectorReading::Selection
            || $parsed->zone !== null || !$this->closes($stream, $stream->skipSpace($end))) {
            return null;
        }
        $draft->resolved = $draft->resolved && $parsed->isFullyResolved();
        if ($parsed->anaphora !== null) {
            $draft->anaphora[(string) $parsed->node['id']] = $parsed->anaphora;
        }
        $draft->last = $end;

        return ['counted' => $parsed->node, 'divisor' => (int) $number->value, 'multiplier' => $multiplier,
            'source' => $stream->source($start, $stream->trimEnd($start, $end)), 'sum' => $named[1]];
    }

    /**
     * **The DON!! cards GIVEN to a card, counted** (one-piece E4/5.1.27, schema 1.9 `Count.sum` of `given_don`, ADR
     * 0274; 6.5.5.1): « −1000 power … **for every DON!! card given to that Character** » — the counted group is DON!!
     * cards and nothing else, the card state `given` follows it, then the destination and a group read whole up to a
     * closing: the number of DON!! cards that card carries, all of them (not only those an earlier instruction gave),
     * is the `given_don` added up over the cards the second group designates. Its anaphora is the caller's to resolve.
     * `null` when that is not what follows the DON!! cards; the draft is advanced past it otherwise.
     *
     * @param array{int, int}                    $at      where the marker starts, and where the DON!! group ends
     * @param array{array<string, mixed>, int}   $counted the counted group, and the modifier's value per card
     *
     * @return array<string, mixed>|null
     */
    private function givenTo(
        TokenSpan $stream,
        ImperativeDraft $draft,
        array $at,
        array $counted,
        string $id,
        string $section,
    ): ?array {
        [$start, $end] = $at;
        [$don, $multiplier] = $counted;
        if ($don['categories'] !== [self::DON] || $don['filters'] !== [] || $don['owner'] !== null
            || $don['quantity'] !== null) {
            return null;
        }
        $state = $this->vocabulary->match('state', $stream, $stream->skipSpace($end));
        $to = $state === null || $state[1] !== self::GIVEN ? null
            : $this->vocabulary->match('destination', $stream, $stream->skipSpace($state[0]));
        $from = $to === null ? null : $stream->skipSpace($to[0]);
        $parsed = $from === null ? null : $this->selectors->parse(
            $stream->slice($from, $stream->count()),
            $id,
            'count',
            $section,
            $this->language,
        );
        $last = $from === null || $parsed === null ? 0 : $from + $parsed->consumed;
        if ($parsed === null || $parsed->node === null || $parsed->reading !== SelectorReading::Selection
            || $parsed->zone !== null || !$parsed->isFullyResolved()
            || !$this->closes($stream, $stream->skipSpace($last))) {
            return null;
        }
        if ($parsed->anaphora !== null) {
            $draft->anaphora[(string) $parsed->node['id']] = $parsed->anaphora;
        }
        $draft->last = $last;

        return ['counted' => $parsed->node, 'divisor' => 1, 'multiplier' => $multiplier,
            'source' => $stream->source($start, $stream->trimEnd($start, $last)), 'sum' => self::GIVEN_DON];
    }

    /**
     * The form of a `distinct` value the counted group read as its own part (`Selector.distinct`, schema 1.9), taken
     * back as what the COUNT makes distinct (`Count.distinct`, schema 1.7): the group's source ends where the form
     * starts, as when the form was read after the group.
     *
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, array{int, string}}
     */
    private function distinctOut(TokenSpan $stream, array $node, int $end): array
    {
        $id = (string) $node['distinct'];
        unset($node['distinct']);
        $first = $stream->indexOf((int) $node['source']['start']) ?? 0;
        $last = $stream->trimEnd($first, $end);
        for ($at = $first + 1; $at < $last; ++$at) {
            if (($this->vocabulary->match(self::DISTINCT, $stream, $at)[0] ?? null) === $last) {
                $node['source'] = $stream->source($first, $stream->trimEnd($first, $at));
                break;
            }
        }

        return [$node, [$end, $id]];
    }

    /**
     * The counted group taken up by a participle printed after it (« for every card trashed »): the cards the earlier
     * instruction of that verb moved (`ParticipleAnaphora`). A DESTINATION may follow the participle (« for every 3
     * cards placed **at the bottom of your deck** », E4/5.1.10): it is the zone that instruction moved them to, carried
     * on the participle (`to`) so that only an instruction of that verb TO that zone is taken up — never dropped.
     * The node and the index after what was read; both unchanged when no participle is printed at `$end`.
     *
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, int}
     */
    private function taken(TokenSpan $stream, array $node, int $end, string $id, string $section): array
    {
        $at = $stream->skipSpace($end);
        $participle = $this->participle($stream, $at);
        if ($participle === null) {
            return [$node, $end];
        }
        $last = $participle[0];
        $zone = $this->selectors->parse(
            $stream->slice($stream->skipSpace($last), $stream->count()),
            $id,
            'zone',
            $section,
            $this->language,
        );
        $to = $zone->reading === SelectorReading::Zone && $zone->direction === 'destination' ? $zone->zone : null;
        $last = $to === null ? $last : $stream->skipSpace($last) + $zone->consumed;
        $node[ParsedSelector::PARTICIPLE] = ['verb' => $participle[1], 'source' => $stream->source($at, $last),
            'plural' => false, ...($to === null ? [] : ['to' => $to])];

        return [$node, $last];
    }

    /**
     * A past participle at `$at` printed AFTER the counted noun (« for every card **trashed** », E4/5.1.6): the index
     * after it and its verb, when a single verb's participle form without a gap is printed there; `null` otherwise.
     *
     * @return array{int, string}|null
     */
    private function participle(TokenSpan $stream, int $at): ?array
    {
        $found = null;
        foreach ($this->vocabulary->verbs as $form) {
            $end = $form->isParticiple() && !$form->hasGap() ? $stream->match($form->pattern, $at) : null;
            if ($end !== null && ($found === null || $end > $found[0])) {
                $found = [$end, $form->entry->id];
            }
        }

        return $found;
    }

    /**
     * Whether the counted group ends at `$at`: the end of the clause, a punctuation, a connector or a duration
     * (« for each of your Characters **during this turn** »). Anything else qualifies the counted cards in a way the
     * group did not read: the count is not read here (the DON!! cards given to a card are, by {@see self::givenTo()}).
     */
    private function closes(TokenSpan $stream, int $at): bool
    {
        $token = $stream->tokens[$at] ?? null;
        if ($token === null || \in_array($token->kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true)) {
            return true;
        }
        foreach (self::CLOSING as $group) {
            if ($this->vocabulary->match($group, $stream, $at) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * The counted selector and the divisor, or `null` when the group is not a selection or its quantity is not a
     * plain number.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function counted(TokenSpan $stream, ParsedSelector $parsed): ?array
    {
        $node = $parsed->node;
        if ($node === null || $parsed->reading !== SelectorReading::Selection) {
            return null;
        }
        $quantity = $node['quantity'];
        if ($quantity === null) {
            return [$node, 1];
        }
        if ($quantity['quantity'] !== self::EXACTLY || $quantity['comparator'] !== null
            || !\is_int($quantity['value']) || $quantity['value'] < 1) {
            return null;
        }
        $after = $stream->indexOf((int) $quantity['source']['end']);
        $first = $after === null ? null : $stream->skipSpace($after);
        if ($first === null || $first >= $stream->count()) {
            return null;
        }
        $node['quantity'] = null;
        $node['source'] = $stream->between($stream->tokens[$first]->start, (int) $node['source']['end']);

        return [$node, $quantity['value']];
    }
}
