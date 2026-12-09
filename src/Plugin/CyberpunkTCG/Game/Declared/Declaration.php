<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;

/**
 * Everything chance and the seats would have decided in a game written to reach a position — cyberpunk E8/2.4,
 * ADR 0665. A value object, read from an array and written back to the same array.
 *
 * <a id="forme"></a>
 * `{rolls, decks, legends, mulligans, answers, gigs}`, every per-seat key a list of two entries, seat 0 then seat 1:
 *
 * - **`rolls`** — the throws of 7.5.1 (ADR 0670), each `[d20 of seat 0, d20 of seat 1]`, re-throws included: every
 *   throw but the last a tie, the last not. The VALUES are declared and not the seat that chooses: the engine draws
 *   them, the step shows them, and a tie is part of the position;
 * - **`decks`**, **`legends`**, **`mulligans`** — the order of a pile ([`DeclaredPile`](DeclaredPile.php)) after its
 *   shuffle (7.6.1, 7.7.1, 7.9.3.2), top first, each entry an identity of the origin (`s0-m12`, `s1-l2`) or the key of
 *   a card (its slug), which takes the first copy of the list not named yet. An order may fix only the TOP of a pile:
 *   the rest follows the order of the list (`GameOrigin`, ancre `identites`); an empty list is the list order;
 * - **`answers`** — the action identifiers each seat gives, in the order it is asked, the CPU's included: a position
 *   that depended on a policy would not be declared;
 * - **`gigs`** — the value each seat's « roll in » shows (8.6.5.2, ADR 0688), in the order that seat rolls its Gigs
 *   in, whatever die it chooses: the first entry of a seat is its first roll (E8/2.6, [`DeclaredGigRolls`](
 *   DeclaredGigRolls.php)). A roll not declared is not drawn: the game stops on `UndeclaredDraw`.
 *
 * A declaration says WHAT it fixes, never at which rank: the engine translates it ([`DeclaredSetupDraws`](
 * DeclaredSetupDraws.php)). What only the origin can judge (a card the list does not have, a wrong number of copies)
 * is judged by [`DeclaredGame::of()`](DeclaredGame.php); the shape is judged here. Both refuse with
 * `DeclarationRefused`, naming the key and the reason.
 */
final readonly class Declaration
{
    private const array KEYS = ['rolls', 'decks', 'legends', 'mulligans', 'answers', 'gigs'];
    private const int D20 = 20;

    /**
     * @param list<array{int, int}>                     $rolls
     * @param array{list<string>, list<string>}         $answers
     * @param array<string, array{list<string>, list<string>}> $orders by `DeclaredPile` value
     * @param array{list<int>, list<int>}               $gigs
     */
    private function __construct(
        public array $rolls,
        public array $answers,
        private array $orders,
        public array $gigs = [[], []],
    ) {
    }

    /**
     * @param list<array{int, int}>                  $rolls
     * @param array{0?: list<string>, 1?: list<string>} $answers
     * @param array{0?: list<string>, 1?: list<string>} $decks
     * @param array{0?: list<string>, 1?: list<string>} $legends
     * @param array{0?: list<string>, 1?: list<string>} $mulligans
     * @param array{0?: list<int>, 1?: list<int>}       $gigs
     */
    public static function of(
        array $rolls,
        array $answers = [],
        array $decks = [],
        array $legends = [],
        array $mulligans = [],
        array $gigs = [],
    ): self {
        return self::fromArray([
            'rolls' => $rolls,
            'decks' => $decks,
            'legends' => $legends,
            'mulligans' => $mulligans,
            'answers' => $answers,
            'gigs' => $gigs,
        ]);
    }

    /** @param array<mixed> $data `rolls` required, every other key optional; an unknown key is refused */
    public static function fromArray(array $data): self
    {
        $unknown = array_diff(array_map('strval', array_keys($data)), self::KEYS);
        if ([] !== $unknown) {
            throw new DeclarationRefused(implode(', ', $unknown), sprintf(
                'a declaration has the keys %s and nothing else.',
                implode(', ', self::KEYS),
            ));
        }
        $orders = [];
        foreach (DeclaredPile::cases() as $pile) {
            $orders[$pile->value] = self::perSeat($data, $pile->value);
        }

        return new self(
            self::rolls($data['rolls'] ?? null),
            self::perSeat($data, 'answers'),
            $orders,
            self::gigs($data['gigs'] ?? []),
        );
    }

    /**
     * The order declared for a pile of a seat, top first; `[]` when nothing is fixed.
     *
     * @return list<string>
     */
    public function order(DeclaredPile $pile, int $seat): array
    {
        return $this->orders[$pile->value][$seat];
    }

    /** The seat that chooses (7.5.2): the higher d20 of the last throw. */
    public function chooser(): int
    {
        $last = $this->rolls[count($this->rolls) - 1];

        return $last[0] > $last[1] ? 0 : 1;
    }

    /**
     * <a id="reprise-au-point"></a>
     * The same declaration, resumed after the answers a log already holds (cyberpunk E8/4.5): each seat's answers
     * lose the first ones it gave — its facts in the log ([the rank](DeclaredAnswers.php#le-rang)). Draws and orders
     * are kept whole, their rank being the state's `randomDraws` and not a count of answers. A game copied at a point,
     * whose log is empty there, answers next what this declaration declares first.
     */
    public function resumedAfter(FactLog $log): self
    {
        $answers = [
            array_slice($this->answers[0], DeclaredAnswers::rank($log, 0)),
            array_slice($this->answers[1], DeclaredAnswers::rank($log, 1)),
        ];

        return new self($this->rolls, $answers, $this->orders, $this->gigs);
    }

    /**
     * @return array{rolls: list<array{int, int}>, decks: array{list<string>, list<string>},
     *     legends: array{list<string>, list<string>}, mulligans: array{list<string>, list<string>},
     *     answers: array{list<string>, list<string>}, gigs: array{list<int>, list<int>}}
     */
    public function toArray(): array
    {
        return [
            'rolls' => $this->rolls,
            'decks' => $this->orders[DeclaredPile::Deck->value],
            'legends' => $this->orders[DeclaredPile::Legends->value],
            'mulligans' => $this->orders[DeclaredPile::Mulligan->value],
            'answers' => $this->answers,
            'gigs' => $this->gigs,
        ];
    }

    /**
     * 8.6.5.2, 6.3.3: per seat, the values its rolls in show — each from 1 to 20; whether it fits the die chosen is the
     * draw's to judge (`DeclaredChance`), the die being an answer.
     *
     * @return array{list<int>, list<int>}
     */
    private static function gigs(mixed $value): array
    {
        if (!is_array($value) || array_diff(array_keys($value), [0, 1]) !== []) {
            throw new DeclarationRefused('gigs', 'a list per seat, seat 0 then seat 1, is expected.');
        }
        $read = [[], []];
        foreach ([0, 1] as $seat) {
            $values = $value[$seat] ?? [];
            if (!is_array($values) || !array_is_list($values)) {
                throw new DeclarationRefused(sprintf('gigs.%d', $seat), 'a list of values is expected.');
            }
            foreach ($values as $roll) {
                if (!is_int($roll) || $roll < 1 || $roll > self::D20) {
                    throw new DeclarationRefused(
                        sprintf('gigs.%d', $seat),
                        'a Gig shows a value from 1 to 20 (6.3.3).',
                    );
                }
                $read[$seat][] = $roll;
            }
        }

        return $read;
    }

    /**
     * 7.5.1, ADR 0670: at least one throw, each d20 in [1, 20], every throw but the last a tie, the last not.
     *
     * @return list<array{int, int}>
     */
    private static function rolls(mixed $rolls): array
    {
        if (!is_array($rolls) || [] === $rolls || !array_is_list($rolls)) {
            throw new DeclarationRefused('rolls', 'a list of one throw or more is required (7.5.1, ADR 0670).');
        }
        $read = [];
        foreach ($rolls as $index => $throw) {
            if (!is_array($throw) || 2 !== count($throw) || !array_is_list($throw)
                || !is_int($throw[0]) || !is_int($throw[1])
                || min($throw) < 1 || max($throw) > self::D20) {
                throw new DeclarationRefused(sprintf('rolls.%d', $index), 'a throw is two d20, [seat 0, seat 1].');
            }
            $last = $index === count($rolls) - 1;
            if ($last === ($throw[0] === $throw[1])) {
                throw new DeclarationRefused(sprintf('rolls.%d', $index), $last
                    ? 'the last throw is a tie: nobody would choose, and a tie is thrown again (ADR 0670).'
                    : 'only a tie is thrown again: this throw already names the seat that chooses (ADR 0670).');
            }
            $read[] = [$throw[0], $throw[1]];
        }

        return $read;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array{list<string>, list<string>}
     */
    private static function perSeat(array $data, string $key): array
    {
        $value = $data[$key] ?? [];
        if (!is_array($value) || array_diff(array_keys($value), [0, 1]) !== []) {
            throw new DeclarationRefused($key, 'a list per seat, seat 0 then seat 1, is expected.');
        }

        return [self::strings($value[0] ?? [], $key . '.0'), self::strings($value[1] ?? [], $key . '.1')];
    }

    /** @return list<string> */
    private static function strings(mixed $value, string $where): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new DeclarationRefused($where, 'a list of identifiers is expected.');
        }
        foreach ($value as $entry) {
            if (!is_string($entry) || '' === $entry) {
                throw new DeclarationRefused($where, 'every entry is a non-empty string.');
            }
        }

        return $value;
    }
}
