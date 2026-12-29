<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;

/**
 * One campaign of the study of the search, its synthesis reduced to what the tables print, all from the studied deck.
 * It adds rows the engine counted and counts nothing itself; no row is left out for its small sample.
 *
 * @phpstan-type Rate array{games: int, wins: int, draws: int}
 * @phpstan-type Estimate array{decisions: int, estimates: int}
 * @phpstan-type Choice array{offered: int, chosen: int, taken: Estimate, rejected: Estimate}
 * @phpstan-type Answers array{applied: array{Estimate, Estimate}, declined: array{Estimate, Estimate}}
 * @phpstan-type Combo array{games: int, value: int}
 */
final readonly class StudyCampaign
{
    public const array POSITIONS = ['first' => 'premier', 'second' => 'second'];

    /** What the card named first does to the second, by the form of their link. */
    private const array ACTS = [
        'equipped' => 'posée sur',
        'played' => 'joue',
        'targeted' => 'cible',
        'triggered' => 'déclenche',
    ];

    /**
     * @param array<string, array<string, Rate>> $rates by signature, then position
     * @param array<string, array<string, Choice>> $choices by kind, then card; the kind alone is under `''`
     * @param array<string, Answers> $optional by card; each answer has the action taken, then the best one rejected
     * @param array<string, array<string, array<string, Combo>>> $combos by signature, position, then cards and links
     * @param array<string, array<string, array<int, int>>> $cut the combos the limit of the synthesis left out, by
     *                                                           signature, position, then length
     * @param ComboDefinition $definition what its combos are: two definitions do not compare
     */
    private function __construct(
        public int $games,
        public string $fingerprint,
        public array $rates,
        public array $choices,
        public array $optional,
        public array $combos,
        public array $cut,
        public ComboDefinition $definition,
    ) {
    }

    /** @param array<string, mixed> $synthesis one that carries its actions and its combos */
    public static function of(array $synthesis): self
    {
        $rates = $choices = $optional = $combos = $cut = [];
        $definition = ComboDefinition::of($synthesis['opponents'][0]['first']['combos']['deck']);
        foreach ($synthesis['opponents'] as $opponent) {
            foreach (array_keys(self::POSITIONS) as $position) {
                $read = $opponent[$position];
                ['games' => $games, 'wins' => $wins, 'draws' => $draws] = $read;
                $signature = (string) $opponent['signature'];
                $rates[$signature][$position] = ['games' => $games, 'wins' => $wins, 'draws' => $draws];
                self::addActions($choices, $read['actions']);
                self::addSearch($choices, $optional, $read['search']['deck'] ?? null);
                $family = $read['combos']['deck'][$definition->key()];
                foreach ($family['suites'] as $suite) {
                    $combos[$signature][$position][self::named($suite)]
                        = ['games' => $suite['games'], 'value' => $suite['value']['total']];
                }
                foreach ($family['others'] as $others) {
                    $cut[$signature][$position][$others['length']] = $others['distinct'];
                }
            }
        }
        ksort($choices);
        ksort($optional);
        foreach ($choices as &$cards) {
            ksort($cards);
        }
        $bytes = json_encode($synthesis, \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION);

        return new self(
            $synthesis['games'],
            hash('sha256', $bytes),
            $rates,
            $choices,
            $optional,
            $combos,
            $cut,
            $definition,
        );
    }

    /**
     * The cards in the order they were played, then what links them, each card by its place in the row.
     *
     * @param array<string, mixed> $suite
     */
    private static function named(array $suite): string
    {
        $links = array_map(static fn (array $link): string => \sprintf(
            '%d %s %d',
            $link['from'] + 1,
            self::ACTS[$link['form']],
            $link['to'] + 1,
        ), $suite['links'] ?? []);

        return implode(' → ', $suite['cards']).([] === $links ? '' : ' ('.implode(', ', $links).')');
    }

    /**
     * @param array<string, array<string, Choice>> $choices
     * @param list<array<string, mixed>> $turns
     */
    private static function addActions(array &$choices, array $turns): void
    {
        foreach ($turns as $turn) {
            foreach ($turn['kinds'] as $kind) {
                $name = (string) $kind['kind'];
                foreach (['' => $kind, ...array_column($kind['cards'], null, 'card')] as $card => $row) {
                    $sum = $choices[$name][(string) $card] ?? self::noChoice();
                    $sum['offered'] += (int) $row['offered'];
                    $sum['chosen'] += (int) $row['chosen'];
                    $choices[$name][(string) $card] = $sum;
                }
            }
        }
    }

    /**
     * @param array<string, array<string, Choice>> $choices
     * @param array<string, Answers> $optional
     * @param array<string, mixed>|null $search `null` when the studied deck does not search
     */
    private static function addSearch(array &$choices, array &$optional, ?array $search): void
    {
        foreach ($search['choices'] ?? [] as $row) {
            $name = (string) $row['kind'];
            foreach (array_unique(['', (string) $row['card']]) as $card) {
                $sum = $choices[$name][$card] ?? self::noChoice();
                self::add($sum['taken'], $row['chosen']);
                self::add($sum['rejected'], $row['rejected']);
                $choices[$name][$card] = $sum;
            }
        }
        foreach ($search['optionalEffects'] ?? [] as $row) {
            $card = (string) $row['card'];
            $sum = $optional[$card] ?? [
                'applied' => [self::noEstimate(), self::noEstimate()],
                'declined' => [self::noEstimate(), self::noEstimate()],
            ];
            foreach (array_keys($sum) as $answer) {
                self::add($sum[$answer][0], $row[$answer]['chosen']);
                self::add($sum[$answer][1], $row[$answer]['rejected']);
            }
            $optional[$card] = $sum;
        }
    }

    /**
     * @param Estimate $sum
     * @param array{decisions: int, estimates: int} $row
     */
    private static function add(array &$sum, array $row): void
    {
        $sum['decisions'] += $row['decisions'];
        $sum['estimates'] += $row['estimates'];
    }

    /** @return Choice */
    private static function noChoice(): array
    {
        return ['offered' => 0, 'chosen' => 0, 'taken' => self::noEstimate(), 'rejected' => self::noEstimate()];
    }

    /** @return Estimate */
    private static function noEstimate(): array
    {
        return ['decisions' => 0, 'estimates' => 0];
    }
}
