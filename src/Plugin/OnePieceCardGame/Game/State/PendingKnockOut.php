<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * 8.1.3.4 — a K.O. that has NOT happened yet because a replacement effect in play could replace it, and whose
 * player is asked (8.1.3.4.1: « si vous choisissez de ne pas l'appliquer… »). Kept in the state, beside the effects in
 * flight (`EffectResolution::$knockOut`), because a request interrupts it and a rewind must find it where it stopped.
 *
 * <a id="le-ko-en-attente"></a>
 * - `seat`, `card` — the Character that would be K.O.'d, still on the field, in its state;
 * - `byEffectOf` — the cause: null for a battle (7.1.4.1.2), else the seat whose effect K.O.s it (10.2.1.3) — what a
 *   replacement « by your opponent's effect » reads;
 * - `declined` — the seats that chose not to apply theirs (8.1.3.4.1): the active seat is asked first, then the other
 *   (8.1.3.4.2);
 * - `then` — the Characters the SAME instruction K.O.s after this one (« K.O. up to 2 »), in order, by the same cause;
 * - `applying` — the replacement its player chose to apply, while its action asks more of him (« place 3 cards from
 *   your trash at the bottom of your deck in any order »: which cards, then their order —
 *   `Resolve/KoReplacements#en-plusieurs-demandes`), null otherwise; `chosen` — the cards it designated so far, in the
 *   order chosen;
 * - <a id="un-renvoi"></a>`to` — null for a K.O.; else the card is not K.O.'d but RETURNED from the field by an
 *   effect, to this zone (the hand, the bottom of the deck — `Resolve/FieldVerbs#renvoyer`), and only what protects
 *   it from LEAVING the field may forbid or replace it (4.11.2, ADR 0331). Written only when not null.
 * - <a id="vers-la-vie"></a>`top`, `faceUp` — a card returned to its owner's LIFE (`to` the Life, « Add up to 1 of
 *   your opponent's Characters … to the top or bottom of your opponent's Life cards face-up »,
 *   `Resolve/FieldVerbForms#ajouter-a-la-vie`): placed on top or at the bottom, face up or down (3.10.2, 3.10.2.1).
 *   Written only when true, and only with `to` the Life.
 */
#[Draft]
final readonly class PendingKnockOut
{
    /**
     * @param list<int>    $declined
     * @param list<string> $then
     * @param list<string> $chosen
     */
    public function __construct(
        public int $seat,
        public string $card,
        public ?int $byEffectOf,
        public array $declined = [],
        public array $then = [],
        public ?QueuedEffect $applying = null,
        public array $chosen = [],
        public ?ZoneKind $to = null,
        public bool $top = false,
        public bool $faceUp = false,
    ) {
        if (($top || $faceUp) && ZoneKind::Life !== $to) {
            throw new \InvalidArgumentException('Only a card returned to the Life lands on top or face up (3.10.2).');
        }
        foreach ([$seat, $byEffectOf ?? 0, ...$declined] as $side) {
            if (0 !== $side && 1 !== $side) {
                throw new \InvalidArgumentException(sprintf('A K.O. names seat 0 or 1, not %d.', $side));
            }
        }
        Identities::check([$card, ...$then, ...$chosen], 'A K.O. awaiting its replacement');
        if (null === $applying && [] !== $chosen) {
            throw new \InvalidArgumentException('Only a replacement being applied designates cards.');
        }
    }

    public function declinedBy(int $seat): self
    {
        return new self(
            $this->seat,
            $this->card,
            $this->byEffectOf,
            [...$this->declined, $seat],
            $this->then,
            to: $this->to,
            top: $this->top,
            faceUp: $this->faceUp,
        );
    }

    /** The replacement `$applying` chosen, its action asking which cards (none designated yet). */
    public function applying(QueuedEffect $applying): self
    {
        return new self(
            $this->seat,
            $this->card,
            $this->byEffectOf,
            $this->declined,
            $this->then,
            $applying,
            to: $this->to,
            top: $this->top,
            faceUp: $this->faceUp,
        );
    }

    /** @param list<string> $ids designated by the replacement being applied, after those already chosen */
    public function choosing(array $ids): self
    {
        $applying = $this->applying ?? throw new \LogicException('No replacement is being applied.');

        return new self(
            $this->seat,
            $this->card,
            $this->byEffectOf,
            $this->declined,
            $this->then,
            $applying,
            [...$this->chosen, ...$ids],
            $this->to,
            $this->top,
            $this->faceUp,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['seat' => $this->seat, 'card' => $this->card, 'byEffectOf' => $this->byEffectOf,
            'declined' => $this->declined, 'then' => $this->then, 'applying' => $this->applying?->toArray(),
            'chosen' => $this->chosen] + (null === $this->to ? [] : ['to' => $this->to->value])
            + ($this->top ? ['top' => true] : []) + ($this->faceUp ? ['faceUp' => true] : []);
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $declined = array_map(static function (mixed $seat): int {
            return is_int($seat) ? $seat : throw new \InvalidArgumentException('A seat that declined is a number.');
        }, array_values(ArrayReader::array($data, 'declined')));
        $cards = static fn (string $key): array => array_map(static function (mixed $card): string {
            return is_string($card) ? $card : throw new \InvalidArgumentException('A K.O. awaiting names cards.');
        }, array_values(ArrayReader::array($data, $key)));
        $applying = ArrayReader::nullableArray($data, 'applying');

        return new self(
            ArrayReader::int($data, 'seat'),
            ArrayReader::string($data, 'card'),
            ArrayReader::nullableInt($data, 'byEffectOf'),
            $declined,
            $cards('then'),
            null === $applying ? null : QueuedEffect::fromArray($applying),
            $cards('chosen'),
            array_key_exists('to', $data) ? ZoneKind::from(ArrayReader::string($data, 'to')) : null,
            self::flag($data, 'top'),
            self::flag($data, 'faceUp'),
        );
    }

    /**
     * [Vers la Vie](#vers-la-vie) — a key written only as true.
     *
     * @param array<mixed> $data
     */
    private static function flag(array $data, string $key): bool
    {
        if (array_key_exists($key, $data) && true !== $data[$key]) {
            throw new \InvalidArgumentException(sprintf('State key "%s" is written only as true.', $key));
        }

        return array_key_exists($key, $data);
    }
}
