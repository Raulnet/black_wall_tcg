<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The chains two lists weigh the most differently (cyberpunk E17/5.1): the same play, against the same signature, at
 * the same position, by its value per game. A total would only say which list was played the most.
 *
 * **Two games on both sides at least**: one game is not a mean. What is left out is counted ({@see pairs()}).
 *
 * @phpstan-type Weight array{list: string, games: int, value: int, mean: float}
 * @phpstan-type Gap array{play: array<string, mixed>, signature: string, position: string, more: Weight, less: Weight}
 */
final readonly class WeightGaps
{
    public const int GAMES = 2;

    public const int SHOWN = 15;

    private const array POSITIONS = ['first' => 'premier', 'second' => 'second'];

    /** @param list<Gap> $gaps */
    private function __construct(private array $gaps)
    {
    }

    /** @param list<array<string, mixed>> $playbooks */
    public static function of(array $playbooks): self
    {
        $weights = $plays = [];
        foreach ($playbooks as $playbook) {
            foreach ($playbook['plays'] as $play) {
                foreach (BookRows::isChain($play) ? BookRows::weighed($play) : [] as [$signature, $position, $answer]) {
                    if (0 < $answer['games']) {
                        $name = ComboLinks::name($play);
                        $plays[$name] = $play;
                        $weights[$name][$signature][$position][] = [
                            'list' => $playbook['deck']['list'],
                            'games' => $answer['games'],
                            'value' => $answer['value']['total'],
                            'mean' => $answer['value']['total'] / $answer['games'],
                        ];
                    }
                }
            }
        }
        $gaps = [];
        ksort($weights);
        foreach ($weights as $name => $matchups) {
            foreach ($matchups as $signature => $positions) {
                foreach ($positions as $position => $lists) {
                    foreach (self::two($lists) as [$more, $less]) {
                        $gaps[] = ['play' => $plays[$name]] + compact('signature', 'position', 'more', 'less');
                    }
                }
            }
        }

        return new self($gaps);
    }

    /** @return array{all: int, kept: int} the pairs of lists that can be compared, and those the table reads */
    public function pairs(): array
    {
        return ['all' => \count($this->gaps), 'kept' => \count($this->kept())];
    }

    public function table(): string
    {
        $kept = $this->kept();
        usort($kept, static fn (array $one, array $other): int => self::gap($other) <=> self::gap($one));

        return Markdown::table(
            ['Play', 'Liens', 'Adversaire', 'Position', 'Le pèse le plus', 'Le pèse le moins', 'Écart'],
            array_map(static fn (array $gap): array => [
                implode(' → ', array_map(static fn (string $card): string => '`'.$card.'`', $gap['play']['cards'])),
                '`'.ComboLinks::of($gap['play']['links']).'`',
                '`'.$gap['signature'].'`',
                self::POSITIONS[$gap['position']],
                self::weight($gap['more']),
                self::weight($gap['less']),
                Markdown::number(self::gap($gap)),
            ], \array_slice($kept, 0, self::SHOWN)),
            6,
        );
    }

    /** @return list<Gap> */
    private function kept(): array
    {
        return array_values(array_filter(
            $this->gaps,
            static fn (array $gap): bool => self::GAMES <= min($gap['more']['games'], $gap['less']['games']),
        ));
    }

    /**
     * @param list<Weight> $lists
     *
     * @return iterable<array{Weight, Weight}> each pair of them, the one of the greater mean first
     */
    private static function two(array $lists): iterable
    {
        foreach ($lists as $rank => $one) {
            foreach (\array_slice($lists, $rank + 1) as $other) {
                yield $one['mean'] >= $other['mean'] ? [$one, $other] : [$other, $one];
            }
        }
    }

    /** @param Gap $gap */
    private static function gap(array $gap): float
    {
        return $gap['more']['mean'] - $gap['less']['mean'];
    }

    /** @param Weight $of */
    private static function weight(array $of): string
    {
        return \sprintf('`%s` : %s (%d parties)', $of['list'], Markdown::number($of['mean']), $of['games']);
    }
}
