<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Replacement;

use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\ReplacedMark;

/**
 * <a id="l-action"></a>
 * An action a replacement effect may replace — cyberpunk E8/2.21, 10.24: the ones the corpus replaces, read where the
 * engine performs them.
 *
 * - `defeat` of one piece (11.6) — `seat` the seat that controls it, the affected player (10.28.1);
 * - `steal` of one Gig die (11.5.1) — `seat` the seat whose Gig area holds it, `actor` the piece that steals, `null`
 *   when no piece does (a player's effect).
 */
final readonly class Action
{
    private function __construct(
        public string $verb,
        public int $seat,
        public ?string $card = null,
        public ?DieIdentity $die = null,
        public ?string $actor = null,
    ) {
    }

    public static function defeat(int $seat, string $card): self
    {
        return new self('defeat', $seat, $card);
    }

    public static function steal(int $seat, DieIdentity $die, ?string $actor): self
    {
        return new self('steal', $seat, null, $die, $actor);
    }

    /** The mark of the line `$line` of `$source` met by this action, still to be offered. */
    public function mark(string $source, int $line): ReplacedMark
    {
        return new ReplacedMark(
            $source,
            $line,
            $this->verb,
            null === $this->card ? [] : [$this->card],
            null === $this->die ? [] : [$this->die],
        );
    }

    /** Whether the mark is about this action. */
    public function names(ReplacedMark $mark): bool
    {
        return $this->mark($mark->card, $mark->line)->about($mark);
    }

    /** What the event binds at `$at` (`effects.0.condition.event.target`, `triggers.0.event.target`). */
    public function binding(string $at): Binding
    {
        return new Binding($at, null === $this->card ? [] : [$this->card], null === $this->die ? [] : [$this->die]);
    }

    /** @return array{verb: string, seat: int, cards: list<string>, dice: list<array{owner: int, shape: string}>} */
    public function toArray(): array
    {
        return [
            'verb' => $this->verb,
            'seat' => $this->seat,
            'cards' => null === $this->card ? [] : [$this->card],
            'dice' => null === $this->die ? [] : [$this->die->toArray()],
        ];
    }
}
