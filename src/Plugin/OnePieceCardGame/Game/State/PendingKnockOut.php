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
 * - `then` — the Characters the SAME instruction K.O.s after this one (« K.O. up to 2 »), in order, by the same cause.
 */
#[Draft]
final readonly class PendingKnockOut
{
    /**
     * @param list<int>    $declined
     * @param list<string> $then
     */
    public function __construct(
        public int $seat,
        public string $card,
        public ?int $byEffectOf,
        public array $declined = [],
        public array $then = [],
    ) {
        foreach ([$seat, $byEffectOf ?? 0, ...$declined] as $side) {
            if (0 !== $side && 1 !== $side) {
                throw new \InvalidArgumentException(sprintf('A K.O. names seat 0 or 1, not %d.', $side));
            }
        }
        Identities::check([$card, ...$then], 'A K.O. awaiting its replacement');
    }

    public function declinedBy(int $seat): self
    {
        return new self($this->seat, $this->card, $this->byEffectOf, [...$this->declined, $seat], $this->then);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['seat' => $this->seat, 'card' => $this->card, 'byEffectOf' => $this->byEffectOf,
            'declined' => $this->declined, 'then' => $this->then];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $declined = array_map(static function (mixed $seat): int {
            return is_int($seat) ? $seat : throw new \InvalidArgumentException('A seat that declined is a number.');
        }, array_values(ArrayReader::array($data, 'declined')));
        $then = array_map(static function (mixed $card): string {
            return is_string($card) ? $card : throw new \InvalidArgumentException('A K.O. to come names a card.');
        }, array_values(ArrayReader::array($data, 'then')));

        return new self(
            ArrayReader::int($data, 'seat'),
            ArrayReader::string($data, 'card'),
            ArrayReader::nullableInt($data, 'byEffectOf'),
            $declined,
            $then,
        );
    }
}
