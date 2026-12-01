<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * ONE move of a step (one-piece E5/4.6) — a case of `StepMoveKind` and its fields.
 *
 * <a id="carte"></a>
 * **A card move keeps the two states it goes between** (`$from`, `$to`): the card is named, for a seat, as that seat
 * sees it in them (`StepNames`). A move inside a step goes between INTERMEDIATE states when the step has some — the
 * mulligan's hand returned to the deck before the shuffle — so that a hidden card is named by a place that depends on
 * no hidden identity.
 *
 * <a id="revele"></a>
 * **A card REVEALED by its move** (`revealed()`, one-piece E5/4.12) is a card move like the others, which also says,
 * to a seat that did not see the card where it was, the name it had there: `revealed: s1-hand-03`. Only the fact that
 * reveals a card builds it — a Character played from the hand —; the other card moves serve no such key.
 *
 * <a id="effet"></a>
 * **An effect** (`effect()`, one-piece E5/4.19) is no card move — it moves nothing, `$card` stays null and
 * `StepMoves::covers()` does not read it —, but it names a card: the state after the rank (`$seenIn`) says whether a
 * seat sees that card, and a seat that does not is served no move at all (`servedTo()`), the masking of `resolution`.
 *
 * <a id="montre"></a>
 * **A card a search reveals** (`shown()`, one-piece E5/4.20.1) is a `reveal` whose cards are named as the reader sees
 * them in the two states — by identity, or, for a seat that does not see it, by the place its move gives it (no
 * `hidden`: its number is served beside) — the name of the `move` that follows. Its fields keep the identities, which
 * the journal reads.
 *
 * <a id="valeur"></a>
 * **A value or a state an effect poses** (`valued()`, `marked()`, one-piece E5/4.21) names its cards as a `choose`
 * does: as the reader sees them in the two states, else by place and `hidden: true` — a cost changed in a hand. It is
 * no card move (`$card` null). A `mark` of an `[Once Per Turn]` used keeps the state where its card is read
 * (`$seenIn`): a reader that does not see the card is not served it, the masking of `resolution.activated`.
 *
 * <a id="protection"></a>
 * **A protection that plays** (`prevented()`, one-piece E5/4.27.1) keeps the two states of its rank: its `source`, the
 * card the protecting effect comes from, is served to a reader that sees it in one of them, and its key is ABSENT for
 * a reader that sees it in neither — silent, never named by place. It is no card move (`$card` null).
 */
final readonly class StepMove
{
    /**
     * @param array<string, mixed> $fields
     * @param list<string>         $chosen the cards of a `choose`, by identity
     * @param string|null          $verb   [below](#raison) — never served
     */
    private function __construct(
        public StepMoveKind $kind,
        public array $fields,
        public ?string $card = null,
        public ?GameState $from = null,
        public ?GameState $to = null,
        public bool $reveals = false,
        public ?GameState $seenIn = null,
        public bool $nothing = false,
        public array $chosen = [],
        public ?string $verb = null,
    ) {
    }

    /**
     * [Above](#choisi) — the cards `$seat` chose, in its order, each named as the reader sees it in the two states.
     *
     * @param list<string> $cards
     */
    public static function chosen(int $seat, array $cards, ?int $top, GameState $from, GameState $to): self
    {
        $fields = ['seat' => $seat, ...null === $top ? [] : ['top' => $top]];

        return new self(StepMoveKind::Choose, $fields, null, $from, $to, false, null, false, $cards);
    }

    /**
     * [Above](#effet) — the effect `$fields` names, served to a seat only when its card is not hidden from it in
     * `$after`. `$nothing` (never served, `withNothing()`) tells the journal its rank changed nothing else.
     *
     * @param array<string, int|string|null> $fields `seat`, `card`, `effect`, `window`, `outcome` (`EffectSteps`)
     */
    public static function effect(array $fields, GameState $after): self
    {
        return new self(StepMoveKind::Effect, $fields, null, null, null, false, $after);
    }

    /** The same effect move, said to have changed nothing (`effect.nothing`). */
    public function withNothing(): self
    {
        return new self($this->kind, $this->fields, null, null, null, false, $this->seenIn, true);
    }

    /**
     * [Above](#raison) — the same card move, its reason kept and `$fields` (`position`, `rested`) added after its own.
     *
     * @param array<string, mixed> $fields
     */
    public function saying(string $verb, array $fields = []): self
    {
        return new self(
            $this->kind,
            [...$this->fields, ...$fields],
            $this->card,
            $this->from,
            $this->to,
            $this->reveals,
            $this->seenIn,
            $this->nothing,
            $this->chosen,
            $verb,
        );
    }

    /**
     * The same move, `$fields` (`position`) added after its own and no reason given — a cost's move
     * ([`CostSteps`](CostSteps.php#ordre), one-piece E5/4.24).
     *
     * @param array<string, mixed> $fields
     */
    public function adding(array $fields): self
    {
        return new self(
            $this->kind,
            [...$this->fields, ...$fields],
            $this->card,
            $this->from,
            $this->to,
            $this->reveals,
            $this->seenIn,
            $this->nothing,
            $this->chosen,
            $this->verb,
        );
    }

    /** Whether `$names` serves this move at all: an `effect` of a card its seat does not see is not served. */
    public function servedTo(StepNames $names): bool
    {
        if (null === $this->seenIn) {
            return true;
        }
        $card = StepMoveKind::Mark === $this->kind ? ($this->chosen[0] ?? '') : (string) $this->fields['card'];

        return !$names->hides($card, $this->seenIn);
    }

    /**
     * [Above](#valeur) — a `power` or a `cost` on `$card`, named as the reader sees it in `$from` and `$to`.
     *
     * @param array<string, mixed> $fields `seat`, `card`, `amount` or `set`, `until`
     */
    public static function valued(StepMoveKind $kind, array $fields, GameState $from, GameState $to): self
    {
        return new self($kind, $fields, null, $from, $to, false, null, false, [(string) $fields['card']]);
    }

    /**
     * [Above](#valeur) — a `mark` on `$cards`, each named as the reader sees it; served only to a reader that sees
     * its first card in `$seenIn`, when given.
     *
     * @param array<string, mixed> $fields `seat`, `modifies`, `name`, `until` (`player`)
     * @param list<string>         $cards
     */
    public static function marked(
        array $fields,
        array $cards,
        GameState $from,
        GameState $to,
        ?GameState $seenIn = null,
    ): self {
        return new self(StepMoveKind::Mark, $fields, null, $from, $to, false, $seenIn, false, $cards);
    }

    /**
     * [Above](#montre) — `reveal {seat, from, cards: [{card, number}]}` of the cards `$ids` of `$seat`, revealed from
     * `$zone` and named as the reader sees them in `$from` and `$to`.
     *
     * @param list<string> $ids
     */
    public static function shown(int $seat, ZoneKind $zone, array $ids, GameState $from, GameState $to): self
    {
        $cards = [...$from->seat($seat)->cardsById(), ...$to->seat($seat)->cardsById()];
        $fields = ['seat' => $seat, 'from' => ['seat' => $seat, 'zone' => $zone->value], 'cards' => array_map(
            static fn (string $id): array => ['card' => $id, 'number' => $cards[$id]->cardNumber],
            $ids,
        )];

        return new self(StepMoveKind::Reveal, $fields, null, $from, $to, false, null, false, $ids);
    }

    /**
     * [Above](#protection) — a `prevent` whose `source` is served only to a reader that sees it in `$from` or `$to`.
     *
     * @param array<string, mixed> $fields `seat`, `card`, `by`, `source`
     */
    public static function prevented(array $fields, GameState $from, GameState $to): self
    {
        return new self(StepMoveKind::Prevent, $fields, null, $from, $to);
    }

    /** @param array<string, mixed> $fields */
    public static function plain(StepMoveKind $kind, array $fields): self
    {
        return new self($kind, $fields);
    }

    /**
     * @param array{seat: int, zone: string} $where  the place the card leaves
     * @param array{seat: int, zone: string} $whence the place the card reaches
     */
    public static function card(
        string $card,
        array $where,
        array $whence,
        bool $faceDown,
        GameState $from,
        GameState $to,
    ): self {
        $fields = ['from' => $where, 'to' => $whence, 'faceDown' => $faceDown];

        return new self(StepMoveKind::Move, $fields, $card, $from, $to);
    }

    /**
     * [Above](#revele) — a card move whose card a seat that did not see it where it was is told the name it had there.
     *
     * @param array{seat: int, zone: string} $where  the place the card leaves
     * @param array{seat: int, zone: string} $whence the place the card reaches, where both seats see it
     */
    public static function revealed(string $card, array $where, array $whence, GameState $from, GameState $to): self
    {
        $fields = ['from' => $where, 'to' => $whence, 'faceDown' => false];

        return new self(StepMoveKind::Move, $fields, $card, $from, $to, true);
    }

    /** @return array<string, mixed> the move as `$names` serves it */
    public function toArray(StepNames $names): array
    {
        if (StepMoveKind::Prevent === $this->kind && null !== $this->from && null !== $this->to) {
            $source = (string) $this->fields['source'];
            $silent = $names->hides($source, $this->from) && $names->hides($source, $this->to);

            return ['kind' => $this->kind->value, ...$silent ? array_diff_key($this->fields, ['source' => 0])
                : $this->fields];
        }
        if (StepMoveKind::Reveal === $this->kind && null !== $this->from && null !== $this->to) {
            [$from, $to] = [$this->from, $this->to];
            $cards = array_map(static fn (array $card): array => [
                'card' => $names->card((string) $card['card'], $from, $to)['card'],
                'number' => $card['number'],
            ], (array) $this->fields['cards']);

            return ['kind' => $this->kind->value, ...$this->fields, 'cards' => $cards];
        }
        if (StepMoveKind::Choose === $this->kind && null !== $this->from && null !== $this->to) {
            $top = array_diff_key($this->fields, ['seat' => 0]);

            return ['kind' => $this->kind->value, 'seat' => $this->fields['seat'],
                'cards' => $names->chosen($this->chosen, $this->from, $this->to), ...$top];
        }
        if (StepMoveKind::Mark === $this->kind && null !== $this->from && null !== $this->to) {
            $rest = array_diff_key($this->fields, ['seat' => 0]);

            return ['kind' => $this->kind->value, 'seat' => $this->fields['seat'],
                'cards' => $names->chosen($this->chosen, $this->from, $this->to), ...$rest];
        }
        if (null === $this->card && null !== $this->from && null !== $this->to && [] !== $this->chosen) {
            return ['kind' => $this->kind->value, ...$this->fields,
                ...$names->card($this->chosen[0], $this->from, $this->to)];
        }
        if (null === $this->card || null === $this->from || null === $this->to) {
            return ['kind' => $this->kind->value, ...$this->fields];
        }
        $card = $names->card($this->card, $this->from, $this->to);
        $revealed = $this->reveals ? $names->revealed($this->card, $this->from) : null;

        return [
            'kind' => $this->kind->value,
            ...$card,
            ...null === $revealed ? [] : ['revealed' => $revealed],
            ...$this->fields,
        ];
    }
}
