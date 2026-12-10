<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * What one place of an ability stands for in ONE effect: the pieces an event bound or an instruction chose or acted
 * on, which a later instruction designates by an `antecedent` (« it », « that Unit », « them ») or by a link
 * (`if_you_do`), and which nothing re-derives once the moment has passed.
 *
 * - `at` — the place in the ability, as the CardAst's `antecedent.at` writes it ([`AbilityPath`](AbilityPath.php)):
 *   `triggers.0.event.actor` the attacker an `{ATTACK}` or « when … attacks » bound, `triggers.0.event.target` the Gig
 *   stolen, `effects.0.target` the Unit chosen, `effects.0` the instruction itself;
 * - `cards`, `dice`, `seats` — the pieces it stands for, in the order chosen or met (a card by its identity, a die by
 *   its owner and shape, a player by its seat);
 * - `amount` — a number chosen (10.31.3, « up to N ») or counted at resolution (`countedAt`), `null` when none;
 * - `option` — the option chosen of a choice (10.31, « Choose one effect »), its index, `null` when none.
 *
 * **An instruction that took place writes a binding at its own place** (`effects.0`), its pieces in it — the cards
 * drawn, discarded, looked at, searched (10.3.3: a later instruction chooses among them, ADR 0537) —; one declined
 * (`may`, 10.26) or that could not happen at all (10.6.1) writes none: `if_you_do` reads that absence.
 */
final readonly class Binding
{
    private const array KEYS = ['at', 'cards', 'dice', 'seats', 'amount', 'option'];

    /**
     * @param list<string>      $cards
     * @param list<DieIdentity> $dice
     * @param list<int>         $seats
     */
    public function __construct(
        public string $at,
        public array $cards = [],
        public array $dice = [],
        public array $seats = [],
        public ?int $amount = null,
        public ?int $option = null,
    ) {
        AbilityPath::check($at, 'place of a binding');
        foreach ($seats as $seat) {
            AbilityPath::seat($seat, 'player a binding names');
        }
        if (null !== $amount && $amount < 0 || null !== $option && $option < 0) {
            throw new \InvalidArgumentException('A number chosen and an option are not negative (10.31.3).');
        }
    }

    /**
     * @return array{at: string, cards: list<string>, dice: list<array{owner: int, shape: string}>, seats: list<int>,
     *     amount: ?int, option: ?int}
     */
    public function toArray(): array
    {
        return [
            'at' => $this->at,
            'cards' => $this->cards,
            'dice' => array_map(static fn (DieIdentity $die): array => $die->toArray(), $this->dice),
            'seats' => $this->seats,
            'amount' => $this->amount,
            'option' => $this->option,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'binding');
        $seats = StateReader::array($data, 'seats');
        if (!array_is_list($seats) || [] !== array_filter($seats, static fn (mixed $seat): bool => !is_int($seat))) {
            throw new \InvalidArgumentException('State key "seats" lists seats.');
        }

        return new self(
            StateReader::string($data, 'at'),
            AbilityPath::identities($data, 'cards'),
            array_map(DieIdentity::fromArray(...), StateReader::listOfArrays($data, 'dice')),
            $seats,
            StateReader::nullableInt($data, 'amount'),
            StateReader::nullableInt($data, 'option'),
        );
    }

    /**
     * @param list<self> $bindings
     *
     * @return list<array<string, mixed>>
     */
    public static function listToArray(array $bindings): array
    {
        return array_map(static fn (self $binding): array => $binding->toArray(), $bindings);
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<self>
     */
    public static function listFrom(array $data, string $key): array
    {
        return array_map(self::fromArray(...), StateReader::listOfArrays($data, $key));
    }
}
