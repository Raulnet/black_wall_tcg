<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * <a id="un-remplacement-marque"></a>
 * A replacement effect met by an action that has not happened yet — contract 1.9, cyberpunk E8/2.21, 10.24 to 10.29:
 * what lets the gesture stopped by it resume without offering it twice (10.29.1).
 *
 * - `card`, `line` — the piece whose line it is (a Gear's inherited line: the Gear) and the line of its CardAst;
 * - `verb`, `cards`, `dice` — the action it would replace: `defeat` of one piece, or `steal` of one Gig die;
 * - `applied` — `null` while it is still to be offered (a fight with two losers marks both before the first opens),
 *   `true` once applied (the action does not happen, 10.25), `false` once declined (10.26) or found impossible
 *   (10.27).
 *
 * A mark lives as long as its action waits: the gesture that performs the action, or replaces it, clears them.
 */
final readonly class ReplacedMark
{
    public const array VERBS = ['defeat', 'steal'];

    private const array KEYS = ['card', 'line', 'verb', 'cards', 'dice', 'applied'];

    /**
     * @param list<string>      $cards
     * @param list<DieIdentity> $dice
     */
    public function __construct(
        public string $card,
        public int $line,
        public string $verb,
        public array $cards,
        public array $dice,
        public ?bool $applied = null,
    ) {
        if ('' === $card) {
            throw new \InvalidArgumentException('A replacement is the line of a piece, named by its identity.');
        }
        AbilityPath::line($line);
        if (!\in_array($verb, self::VERBS, true)) {
            throw new \InvalidArgumentException(sprintf('« %s » is no action a replacement waits for.', $verb));
        }
        if (1 !== \count($cards) + \count($dice)) {
            throw new \InvalidArgumentException('A replaced action names one piece or one die.');
        }
    }

    /** The same replacement — line of the same piece — for the same action. */
    public function same(self $other): bool
    {
        return $this->card === $other->card && $this->line === $other->line && $this->about($other);
    }

    /** Whether both name the same action: its verb and its object. */
    public function about(self $other): bool
    {
        return $this->verb === $other->verb && $this->cards === $other->cards
            && array_map(static fn (DieIdentity $die): array => $die->toArray(), $this->dice)
                === array_map(static fn (DieIdentity $die): array => $die->toArray(), $other->dice);
    }

    public function decided(bool $applied): self
    {
        return new self($this->card, $this->line, $this->verb, $this->cards, $this->dice, $applied);
    }

    /**
     * @return array{card: string, line: int, verb: string, cards: list<string>,
     *     dice: list<array{owner: int, shape: string}>, applied: ?bool}
     */
    public function toArray(): array
    {
        return [
            'card' => $this->card,
            'line' => $this->line,
            'verb' => $this->verb,
            'cards' => $this->cards,
            'dice' => array_map(static fn (DieIdentity $die): array => $die->toArray(), $this->dice),
            'applied' => $this->applied,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'replaced mark');
        $applied = $data['applied'];
        if (null !== $applied && !\is_bool($applied)) {
            throw new \InvalidArgumentException('State key "applied" is a boolean or null.');
        }

        return new self(
            StateReader::string($data, 'card'),
            StateReader::int($data, 'line'),
            StateReader::string($data, 'verb'),
            AbilityPath::identities($data, 'cards'),
            array_map(DieIdentity::fromArray(...), StateReader::listOfArrays($data, 'dice')),
            $applied,
        );
    }
}
