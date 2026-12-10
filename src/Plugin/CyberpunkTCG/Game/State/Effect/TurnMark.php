<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * « The first time … each turn » has happened (`first_time_each_turn`, `durations.json`): the event a line waits for
 * once a turn has occurred this turn, so it triggers no more.
 *
 * The FAQ reads it as the first OCCURRENCE of the turn, not the first trigger of a copy: an earlier occurrence counts
 * even when the card was not in play yet, and every copy reads the same first time (FAQ Q127, Q227, Q228, Q229, Q299,
 * Q303). Hence the grain:
 *
 * - `card`, `line` — the corpus card and the line of its CardAst (E8/1.6), **not a copy**: two copies share the mark;
 * - `seat` — the seat the event is read for (« friendly », « rival », « you »: the controller of the copy);
 * - `about` — the piece the event names as « this Unit » (a Gear's bearer, `designates: equipped_card`), by identity,
 *   `null` when the event names a class (« a friendly ARASAKA Unit »): two Gorilla Arms on two Units are two events;
 * - `turn` — the turn it happened in, always the current one: a mark does not outlive its turn.
 */
final readonly class TurnMark
{
    private const array KEYS = ['card', 'line', 'seat', 'about', 'turn'];

    public function __construct(
        public string $card,
        public int $line,
        public int $seat,
        public ?string $about,
        public int $turn,
    ) {
        if ('' === $card || '' === $about) {
            throw new \InvalidArgumentException('A mark names a card, and its piece by an identity or by nothing.');
        }
        AbilityPath::line($line);
        AbilityPath::seat($seat, 'seat of a mark');
        if ($turn < 1) {
            throw new \InvalidArgumentException(sprintf('A mark is made in a turn, from 1, not %d.', $turn));
        }
    }

    /** What two marks of the same first time share. */
    public function key(): string
    {
        return sprintf('%s#%d@%d:%s', $this->card, $this->line, $this->seat, $this->about ?? '-');
    }

    /** @return array{card: string, line: int, seat: int, about: ?string, turn: int} */
    public function toArray(): array
    {
        return [
            'card' => $this->card,
            'line' => $this->line,
            'seat' => $this->seat,
            'about' => $this->about,
            'turn' => $this->turn,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'turn mark');

        return new self(
            StateReader::string($data, 'card'),
            StateReader::int($data, 'line'),
            StateReader::int($data, 'seat'),
            StateReader::nullableString($data, 'about'),
            StateReader::int($data, 'turn'),
        );
    }
}
