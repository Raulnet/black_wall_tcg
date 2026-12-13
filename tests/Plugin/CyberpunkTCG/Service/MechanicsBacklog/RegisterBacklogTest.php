<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\MechanicsBacklog;

use App\Plugin\CyberpunkTCG\Service\MechanicsBacklog\RegisterBacklog;
use PHPUnit\Framework\TestCase;

/**
 * The backlog read from a register WRITTEN HERE, with skipped lines (cyberpunk E8/4.10): the tracked register executes
 * every line, so the order and the grain are proven on this one, never on the tracked file.
 */
final class RegisterBacklogTest extends TestCase
{
    public function test_one_row_per_set_and_capability_ordered_by_ceiling_then_first_then_shared(): void
    {
        $rows = RegisterBacklog::rows(self::register());

        self::assertSame([
            ['S1', 'verb:steal', 'verb', 2, 1, 2],
            ['S1', 'unparsed', 'unparsed', 1, 1, 0],
            ['S1', 'genre:activated', 'genre', 1, 0, 1],
            ['S1', 'condition:compare', 'condition', 0, 0, 1],
            ['S2', 'verb:steal', 'verb', 1, 0, 1],
            ['S2', 'condition:compare', 'condition', 0, 0, 1],
        ], array_map(static fn (array $row): array => [
            $row['family'], $row['mechanic'], $row['detail'],
            $row['cards']['first'], $row['cards']['soleObstacle'], $row['cards']['shared'],
        ], $rows));
        self::assertSame([['id' => 'alpha', 'name' => 'alpha']], $rows[0]['soleObstacleCards']);
        self::assertSame(['bravo', 'echo'], array_column($rows[0]['sharedCards'], 'id'));
        self::assertNull($rows[0]['rule']);
    }

    public function test_the_firsts_of_a_set_are_the_cards_the_register_does_not_execute_there(): void
    {
        $register = self::register();
        $firsts = [];
        foreach (RegisterBacklog::rows($register) as $row) {
            $firsts[$row['family']] = ($firsts[$row['family']] ?? 0) + $row['cards']['first'];
        }

        foreach ($register['sets'] as $set => $counts) {
            self::assertSame($counts['cards'] - $counts['cardsExecuted'] - $counts['cardsWithoutAbility'], $firsts[$set]);
        }
    }

    public function test_a_form_a_handler_does_not_read_is_its_own_mechanic(): void
    {
        $register = self::wrap(
            [self::card('foxtrot', ['S1'], [['skipped', 'form', ['{Quick}']]])],
            ['S1' => self::counts(1, 0)],
        );

        $row = RegisterBacklog::rows($register)[0];

        self::assertSame(['form:{Quick}', 'form', 1], [$row['mechanic'], $row['detail'], $row['cards']['soleObstacle']]);
    }

    public function test_a_register_that_executes_everything_gives_an_empty_backlog(): void
    {
        $register = self::wrap(
            [self::card('delta', ['S1'], [['executed', null, []]])],
            ['S1' => self::counts(1, 1)],
        );

        self::assertSame([], RegisterBacklog::rows($register));
    }

    public function test_a_register_that_disagrees_with_its_own_counts_throws(): void
    {
        $register = self::wrap(
            [self::card('alpha', ['S1'], [['skipped', 'verb', ['verb:steal']]])],
            ['S1' => self::counts(1, 1)],
        );

        $this->expectException(\UnexpectedValueException::class);
        RegisterBacklog::rows($register);
    }

    public function test_a_cause_outside_the_vocabulary_or_another_game_throws(): void
    {
        $outside = self::wrap(
            [self::card('alpha', ['S1'], [['skipped', 'target', ['target:any']]])],
            ['S1' => self::counts(1, 0)],
        );

        try {
            RegisterBacklog::rows($outside);
            self::fail('A cause outside the vocabulary is read.');
        } catch (\InvalidArgumentException) {
        }
        $this->expectException(\InvalidArgumentException::class);
        RegisterBacklog::rows(['game' => 'riftbound'] + $outside);
    }

    /** @return array<string, mixed> */
    private static function register(): array
    {
        return self::wrap([
            self::card('alpha', ['S1'], [['skipped', 'verb', ['verb:steal']]]),
            self::card('bravo', ['S1', 'S2'], [
                ['skipped', 'verb', ['verb:steal']],
                ['skipped', 'condition', ['condition:compare']],
            ]),
            self::card('charlie', ['S1'], [['skipped', 'unparsed', []]]),
            self::card('delta', ['S2'], [['executed', null, []]]),
            self::card('echo', ['S1'], [['skipped', 'genre', ['genre:activated', 'verb:steal']]]),
        ], ['S1' => self::counts(4, 0), 'S2' => self::counts(2, 1)]);
    }

    /**
     * @param list<array<string, mixed>>   $cards
     * @param array<string, array<string, int>> $sets
     *
     * @return array<string, mixed>
     */
    private static function wrap(array $cards, array $sets): array
    {
        return ['game' => 'cyberpunk_tcg', 'sets' => $sets, 'cards' => $cards];
    }

    /** @return array<string, int> */
    private static function counts(int $cards, int $executed): array
    {
        return ['cards' => $cards, 'cardsExecuted' => $executed, 'cardsWithoutAbility' => 0];
    }

    /**
     * @param list<string>                              $sets
     * @param list<array{string, ?string, list<string>}> $lines
     *
     * @return array<string, mixed>
     */
    private static function card(string $slug, array $sets, array $lines): array
    {
        return ['card' => $slug, 'sets' => $sets, 'lines' => array_map(
            static fn (array $line, int $index): array => array_filter([
                'index' => $index, 'genre' => 'triggered', 'state' => $line[0], 'cause' => $line[1],
                'missing' => $line[2],
            ], static fn (mixed $value): bool => null !== $value && [] !== $value),
            $lines,
            array_keys($lines),
        )];
    }
}
