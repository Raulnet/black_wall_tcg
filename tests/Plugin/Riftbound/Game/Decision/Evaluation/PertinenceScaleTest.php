<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * L'échelle de pertinence 0-10 provisoire (task E3/1.9, guideline §6.4) : aucune borne par défaut, des bornes de
 * FIXTURE seulement, et aucun nombre dans la source hors les deux extrémités (RFT-IA-006).
 *
 * Les bornes ci-dessous sont des fixtures : elles exercent la mécanique et ne disent rien des bornes réelles (5.4).
 */
final class PertinenceScaleTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation';

    /** Des bornes de fixture, jamais celles du jeu. */
    private const FIXTURE_BOUNDS = ['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8];

    public function testTheProvisionalScaleIsNamedAndSpansZeroToTen(): void
    {
        $scale = PertinenceScale::provisional();

        self::assertSame('pertinence_0_10_provisional', $scale->name);
        self::assertSame(PertinenceScale::PROVISIONAL, $scale->name);
        self::assertSame(0, $scale->min);
        self::assertSame(10, $scale->max);
        self::assertFalse($scale->hasBounds());
    }

    public function testContainsReadsTheClosedInterval(): void
    {
        $scale = PertinenceScale::provisional();

        self::assertTrue($scale->contains(0));
        self::assertTrue($scale->contains(10));
        self::assertFalse($scale->contains(-1));
        self::assertFalse($scale->contains(11));
    }

    public function testNoBandWithoutDeclaredBounds(): void
    {
        $scale = PertinenceScale::provisional();

        foreach (range(0, 10) as $level) {
            self::assertNull($scale->bandOf($level), (string) $level);
        }
    }

    public function testALevelOutsideTheScaleIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('outside scale "pertinence_0_10_provisional"');

        PertinenceScale::provisional()->bandOf(11);
    }

    public function testTheFourBandsAreReachedWithFixtureBounds(): void
    {
        $scale = PertinenceScale::provisional()->withBounds(self::FIXTURE_BOUNDS);

        self::assertTrue($scale->hasBounds());
        $expected = [
            0 => PertinenceBand::Irrelevant,
            2 => PertinenceBand::Irrelevant,
            3 => PertinenceBand::Marginal,
            4 => PertinenceBand::Marginal,
            5 => PertinenceBand::Relevant,
            7 => PertinenceBand::Relevant,
            8 => PertinenceBand::HighlyRelevant,
            10 => PertinenceBand::HighlyRelevant,
        ];
        foreach ($expected as $level => $band) {
            self::assertSame($band, $scale->bandOf($level), (string) $level);
        }
        $reached = array_map(static fn (int $level): ?PertinenceBand => $scale->bandOf($level), range(0, 10));
        self::assertSame(PertinenceBand::cases(), array_values(array_unique($reached, SORT_REGULAR)));
    }

    public function testWithBoundsLeavesTheOriginalUntouched(): void
    {
        $scale = PertinenceScale::provisional();
        $scale->withBounds(self::FIXTURE_BOUNDS);

        self::assertFalse($scale->hasBounds());
        self::assertNull($scale->bandOf(5));
    }

    /**
     * @return iterable<string, array{array<string, int>, string}>
     */
    public static function refusedBounds(): iterable
    {
        yield 'not increasing' => [['marginal' => 5, 'relevant' => 3, 'highly_relevant' => 8], 'does not rise'];
        yield 'equal, an empty band' => [['marginal' => 3, 'relevant' => 3, 'highly_relevant' => 8], 'does not rise'];
        yield 'at the minimum, an empty lowest band' => [
            ['marginal' => 0, 'relevant' => 5, 'highly_relevant' => 8],
            'does not rise',
        ];
        yield 'above the scale' => [['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 11], 'outside scale'];
        yield 'below the scale' => [['marginal' => -1, 'relevant' => 5, 'highly_relevant' => 8], 'outside scale'];
        yield 'incomplete' => [['marginal' => 3, 'relevant' => 5], 'one lower bound per band'];
        yield 'the lowest band named' => [
            ['irrelevant' => 0, 'marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8],
            'one lower bound per band',
        ];
        yield 'out of order' => [
            ['relevant' => 5, 'marginal' => 3, 'highly_relevant' => 8],
            'one lower bound per band',
        ];
        yield 'unknown band' => [['marginal' => 3, 'relevant' => 5, 'decisive' => 8], 'one lower bound per band'];
    }

    /**
     * @param array<string, int> $bounds
     */
    #[DataProvider('refusedBounds')]
    public function testWithBoundsRefuses(array $bounds, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        PertinenceScale::provisional()->withBounds($bounds);
    }

    /**
     * RFT-IA-006 et `02-9` : aucune borne de bande ni aucune valeur de `θ` dans le code. L'échelle n'admet que ses
     * deux extrémités ; la bande, `θ` et l'exception aucun nombre, hors `declare(strict_types=1)`.
     */
    public function testNoNumberInTheSourcesButTheTwoEndsOfTheScale(): void
    {
        self::assertSame(['0', '10'], self::literalsOf('PertinenceScale'));
        foreach (['PertinenceBand', 'Theta', 'IncomparablePertinenceScale'] as $type) {
            self::assertSame([], self::literalsOf($type), $type);
        }
    }

    /**
     * @return list<string> les littéraux numériques distincts de la source, triés
     */
    private static function literalsOf(string $type): array
    {
        $source = (string) file_get_contents(self::SOURCES . '/' . $type . '.php');
        $source = str_replace('declare(strict_types=1);', '', $source);
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (is_array($token) && in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[$token[1]] = true;
            }
        }
        $literals = array_map('strval', array_keys($literals));
        sort($literals, SORT_NUMERIC);

        return $literals;
    }
}
