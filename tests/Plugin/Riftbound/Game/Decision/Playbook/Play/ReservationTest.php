<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\TestCase;

/**
 * Le vecteur de réservation d'une étape (task E2/1.7) : quatre dimensions fermées (⚖️ E2-5), un entier ≥ 0 par
 * dimension, absente = 0, la dominance composante par composante de l'étage 1 de `08-6-2`, et chaque règle une ligne
 * du règlement (le `grep` ancré de `RulebookNumbers`).
 */
final class ReservationTest extends TestCase
{
    public function test_the_cost_has_four_dimensions(): void
    {
        self::assertCount(4, array_unique(array_column(CostDimension::cases(), 'value')));
        self::assertSame(['energy', 'power', 'cards', 'might'], array_keys(Reservation::zero()->jsonSerialize()));
    }

    public function test_every_dimension_rule_is_a_rule_of_the_rulebook(): void
    {
        foreach (CostDimension::cases() as $dimension) {
            self::assertTrue(RulebookNumbers::existsInRulebook($dimension->rule()), $dimension->value);
        }
    }

    public function test_it_is_built_from_the_indicative_form_of_the_guideline(): void
    {
        $reservation = Reservation::fromArray(['energy' => 3, 'power' => 1, 'cards' => 1, 'might' => 0]);

        self::assertSame(3, $reservation->of(CostDimension::Energy));
        self::assertSame(1, $reservation->of(CostDimension::Power));
        self::assertSame(1, $reservation->of(CostDimension::Cards));
        self::assertSame(0, $reservation->of(CostDimension::Might));
    }

    public function test_an_absent_dimension_is_zero(): void
    {
        $reservation = Reservation::fromArray(['power' => 2]);

        self::assertSame(['energy' => 0, 'power' => 2, 'cards' => 0, 'might' => 0], $reservation->jsonSerialize());
    }

    public function test_is_zero(): void
    {
        self::assertTrue(Reservation::zero()->isZero());
        self::assertTrue(Reservation::fromArray(['energy' => 0, 'might' => 0])->isZero());
        self::assertFalse(Reservation::fromArray(['might' => 1])->isZero());
    }

    public function test_plus_adds_component_by_component(): void
    {
        $sum = Reservation::fromArray(['energy' => 3, 'power' => 1])
            ->plus(Reservation::fromArray(['energy' => 1, 'cards' => 2, 'might' => 4]));

        self::assertSame(['energy' => 4, 'power' => 1, 'cards' => 2, 'might' => 4], $sum->jsonSerialize());
    }

    public function test_dominance_holds_in_one_direction_only(): void
    {
        $large = Reservation::fromArray(['energy' => 3, 'power' => 1, 'cards' => 1]);
        $small = Reservation::fromArray(['energy' => 2, 'cards' => 1]);

        self::assertTrue($large->coversOrEquals($small));
        self::assertFalse($small->coversOrEquals($large));
        self::assertTrue($large->coversOrEquals($large));
        self::assertTrue($small->coversOrEquals(Reservation::zero()));
    }

    public function test_two_reservations_can_be_incomparable(): void
    {
        $runes = Reservation::fromArray(['energy' => 3]);
        $hand = Reservation::fromArray(['cards' => 2]);

        self::assertFalse($runes->coversOrEquals($hand));
        self::assertFalse($hand->coversOrEquals($runes));
    }

    public function test_json_round_trip_keeps_four_keys_in_enum_order(): void
    {
        $reservation = Reservation::fromArray(['might' => 2, 'energy' => 1]);
        $json = json_encode($reservation, \JSON_THROW_ON_ERROR);

        self::assertSame('{"energy":1,"power":0,"cards":0,"might":2}', $json);
        $decoded = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        self::assertEquals($reservation, Reservation::fromArray($decoded));
    }

    public function test_an_unknown_dimension_is_refused_with_its_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"tempo"');

        Reservation::fromArray(['energy' => 1, 'tempo' => 1]);
    }

    public function test_a_non_integer_value_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"power"');

        Reservation::fromArray(['power' => 1.5]);
    }

    public function test_a_negative_value_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"cards"');

        Reservation::fromArray(['cards' => -1]);
    }
}
