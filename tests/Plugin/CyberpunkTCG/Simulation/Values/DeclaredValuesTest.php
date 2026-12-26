<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Values;

use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValue;
use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;
use PHPUnit\Framework\TestCase;

/** Cyberpunk E16/3.2 — `values.json` read: which values, which enter the mean, and their baselines turn by turn. */
final class DeclaredValuesTest extends TestCase
{
    public function test_the_values_are_those_of_the_file_in_its_order(): void
    {
        $values = (new DeclaredValues())->all();

        self::assertSame(
            ['value_resource', 'value_card', 'value_power', 'value_gig', 'value_gig_share', 'value_gig_victory'],
            array_map(static fn (DeclaredValue $value): string => $value->id, $values),
        );
        self::assertSame(
            [true, true, true, true, false, false],
            array_map(static fn (DeclaredValue $value): bool => $value->aggregated, $values),
        );
    }

    /** The tables of `document/values/README.md`, whose link with the file `ValuesTest` holds. */
    public function test_a_baseline_follows_the_position_the_turn_and_its_maximum(): void
    {
        self::assertSame([2, 5, 6, 7, 8, 9, 10], self::line('value_resource', 'first'));
        self::assertSame([4, 5, 6, 7, 8, 9, 10], self::line('value_resource', 'second'));
        self::assertSame([7, 8, 9, 10, 11, 12, 13], self::line('value_card', 'second'));
        self::assertSame([1, 2, 3, 4, 5, 6, 6], self::line('value_gig', 'first'));
        self::assertSame([7, 7, 7, 7, 7, 7, 7], self::line('value_gig_victory', 'first'));
    }

    public function test_a_reference_the_file_does_not_number_is_null(): void
    {
        self::assertNull(self::value('value_power')->declared('first', 3));
        self::assertNull(self::value('value_gig_share')->declared('first', 3));
        self::assertSame('gigsInPlay', self::value('value_gig_share')->sharedReading());
        self::assertNull(self::value('value_gig')->sharedReading());
        self::assertNull(self::value('value_resource')->declared('second', 0), 'no baseline before the first turn');
    }

    /** @return list<int|null> turns 1 to 7 */
    private static function line(string $value, string $position): array
    {
        return array_map(static fn (int $turn): ?int => self::value($value)->declared($position, $turn), range(1, 7));
    }

    private static function value(string $id): DeclaredValue
    {
        foreach ((new DeclaredValues())->all() as $value) {
            if ($value->id === $id) {
                return $value;
            }
        }
        self::fail($id);
    }
}
