<?php

declare(strict_types=1);

namespace App\Tests\Core\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `Term` n'a que trois façons de naître, et chacune refuse ce qui la contredit (1.1, ADR 0166).
 *
 * Les noms, échelles et raisons employés ici sont des chaînes quelconques à dessein : le Core ne
 * les lit pas, donc le test n'en nomme aucune d'un jeu.
 */
final class TermTest extends TestCase
{
    public function test_a_measured_term_carries_its_value_and_native_scale_and_no_reason(): void
    {
        $term = Term::measured('un-terme', 7, 'une-echelle');

        self::assertSame('un-terme', $term->name);
        self::assertSame(7, $term->value);
        self::assertSame('une-echelle', $term->scale);
        self::assertSame(TermStatus::Measured, $term->status);
        self::assertNull($term->reason);
    }

    public function test_an_unavailable_term_carries_a_reason_and_no_value_nor_scale(): void
    {
        $term = Term::unavailable('un-terme', 'une-raison');

        self::assertSame(TermStatus::Unavailable, $term->status);
        self::assertSame('une-raison', $term->reason);
        self::assertNull($term->value);
        self::assertNull($term->scale);
    }

    public function test_a_refused_term_carries_a_reason_and_no_value_nor_scale(): void
    {
        $term = Term::refused('un-terme', 'une-raison');

        self::assertSame(TermStatus::Refused, $term->status);
        self::assertSame('une-raison', $term->reason);
        self::assertNull($term->value);
        self::assertNull($term->scale);
    }

    /**
     * @return iterable<string, array{\Closure(): Term}>
     */
    public static function contradictions(): iterable
    {
        yield 'mesuré sans échelle' => [static fn (): Term => Term::measured('un-terme', 3, '')];
        yield 'mesuré à valeur nulle' => [static fn (): Term => Term::measured('un-terme', null, 'une-echelle')];
        yield 'indisponible sans raison' => [static fn (): Term => Term::unavailable('un-terme', '')];
        yield 'refusé sans raison' => [static fn (): Term => Term::refused('un-terme', ' ')];
    }

    /**
     * @param \Closure(): Term $birth
     */
    #[DataProvider('contradictions')]
    public function test_each_birth_refuses_what_contradicts_it(\Closure $birth): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $birth();
    }

    public function test_to_array_round_trips_every_field(): void
    {
        $terms = [
            Term::measured('un-terme', 2.5, 'une-echelle'),
            Term::measured('un-autre', false, 'booleen'),
            Term::unavailable('un-terme', 'une-raison'),
            Term::refused('un-terme', 'une-autre-raison'),
        ];

        foreach ($terms as $term) {
            $array = $term->toArray();
            $rebuilt = match (TermStatus::from($array['status'])) {
                TermStatus::Measured => Term::measured($array['name'], $array['value'], (string) $array['scale']),
                TermStatus::Unavailable => Term::unavailable($array['name'], (string) $array['reason']),
                TermStatus::Refused => Term::refused($array['name'], (string) $array['reason']),
            };

            self::assertEquals($term, $rebuilt);
            self::assertSame($array, $rebuilt->toArray());
        }

        self::assertSame(
            ['name' => 'un-terme', 'value' => null, 'scale' => null, 'status' => 'refused', 'reason' => 'une-raison'],
            Term::refused('un-terme', 'une-raison')->toArray(),
        );
    }
}
