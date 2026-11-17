<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftResult;
use App\Plugin\OnePieceCardGame\Game\Run\DraftTrace;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use Symfony\Component\Console\Input\InputInterface;

/** The options of `onepiece:game:draft`, read and checked once: an unknown deck, policy or number is refused. */
#[Draft]
final readonly class DraftRequest
{
    /**
     * @param array{0: string, 1: string}         $decks the list names
     * @param array{0: string, 1: string}         $lists their text
     * @param array{0: PolicyName, 1: PolicyName} $names
     */
    private function __construct(
        public array $decks,
        private array $lists,
        public int $seed,
        public int $runs,
        public array $names,
        public GameLimits $limits,
        public ?string $output,
        public bool $dryRun,
    ) {
    }

    public static function from(InputInterface $input, DeckLists $decks): self
    {
        $deck1 = self::text($input, 'deck1');
        $deck2 = self::text($input, 'deck2');
        $runs = self::integer($input, 'runs');
        $output = $input->getOption('output');
        if (null !== $output && $runs > 1) {
            throw new \InvalidArgumentException('--output names ONE trace: it cannot take several runs.');
        }

        return new self(
            [$deck1, $deck2],
            [$decks->text($deck1), $decks->text($deck2)],
            self::integer($input, 'seed', 0),
            $runs,
            [
                PolicyName::fromOption(self::text($input, 'policy1')),
                PolicyName::fromOption(self::text($input, 'policy2')),
            ],
            new GameLimits(self::integer($input, 'turns'), self::integer($input, 'answers')),
            is_string($output) ? $output : null,
            true === $input->getOption('dry-run'),
        );
    }

    /**
     * The origin of each game, by seed — every list checked against 5.1.2 first (`DeckRefused` otherwise).
     *
     * @return array<int, GameState>
     */
    public function origins(PrintedCards $cards): array
    {
        $origins = [];
        for ($seed = $this->seed; $seed < $this->seed + $this->runs; ++$seed) {
            $origins[$seed] = DraftRules::origin($cards, $seed, $this->lists[0], $this->lists[1]);
        }

        return $origins;
    }

    /** @return array{0: SeatPolicy, 1: SeatPolicy} */
    public function policies(): array
    {
        return [$this->names[0]->policy(), $this->names[1]->policy()];
    }

    public function trace(int $seed, DraftResult $result): DraftTrace
    {
        return new DraftTrace($seed, $this->decks, $this->names, $this->limits, $result);
    }

    private static function text(InputInterface $input, string $option): string
    {
        $value = $input->getOption($option);
        if (!is_string($value) || '' === $value) {
            throw new \InvalidArgumentException(sprintf('--%s is required.', $option));
        }

        return $value;
    }

    private static function integer(InputInterface $input, string $option, int $minimum = 1): int
    {
        $value = self::text($input, $option);
        if (!preg_match('/^-?\d+$/', $value) || (int) $value < $minimum) {
            throw new \InvalidArgumentException(sprintf('--%s must be an integer of at least %d.', $option, $minimum));
        }

        return (int) $value;
    }
}
