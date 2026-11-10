<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PositionPhase;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PositionPhaseCondition;
use App\Plugin\Riftbound\Game\Phase;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.7 — la phase de position (guideline §6.3, `04-2-2` §8) : quatre phases, quatre conditions, l'overtime
 * seule l'emporte. Aucun service : ce test tient les comptes, la séparation d'avec la phase de tour et l'absence de
 * tout nombre.
 */
final class PositionPhaseVocabularyTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation';

    public function testFourPhasesAndFourConditions(): void
    {
        self::assertSame(['early', 'mid', 'late', 'overtime'], self::valuesOf(PositionPhase::class));
        self::assertSame(
            ['point_tempo_class', 'income_against_key_turns', 'portfolio_state', 'mode_clock'],
            self::valuesOf(PositionPhaseCondition::class),
        );
    }

    public function testOnlyOvertimePrevails(): void
    {
        $prevailing = array_values(array_filter(
            PositionPhase::cases(),
            static fn (PositionPhase $phase): bool => $phase->prevails(),
        ));

        self::assertSame([PositionPhase::Overtime], $prevailing);
    }

    /**
     * Aucune condition ne lit un numéro de tour : ni le mot `turn`, ni `number`, ni `round` n'est un segment d'un nom
     * de cas ou d'une valeur. `key_turns` est un segment PLURIEL et nommé — les tours clés que DÉCLARENT les Plays
     * (`FlowWindow::keyTurns()`), pas le tour où la partie en est — et la fiche l'impose ; il est le seul admis.
     */
    public function testNoConditionNamesATurnNumber(): void
    {
        foreach ([PositionPhase::class, PositionPhaseCondition::class] as $enum) {
            foreach ($enum::cases() as $case) {
                $snakeName = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $case->name));
                foreach ([$snakeName, $case->value] as $name) {
                    $segments = explode('_', $name);
                    self::assertSame([], array_intersect($segments, ['turn', 'number', 'round']), $name);
                    if (in_array('turns', $segments, true)) {
                        self::assertStringContainsString('key_turns', $name, $name);
                    }
                }
            }
        }
        self::assertSame(['income_against_key_turns'], array_values(array_filter(
            array_map(static fn (PositionPhaseCondition $c): string => $c->value, PositionPhaseCondition::cases()),
            static fn (string $value): bool => str_contains($value, 'turn'),
        )));
    }

    /** La phase de position n'est pas la phase de tour (316) : ni un nom, ni une valeur en commun. */
    public function testSharesNeitherNameNorValueWithTheTurnPhase(): void
    {
        self::assertNotSame(
            (new \ReflectionEnum(Phase::class))->getShortName(),
            (new \ReflectionEnum(PositionPhase::class))->getShortName(),
        );
        self::assertSame(
            ['awaken', 'beginning', 'channel', 'draw', 'main', 'ending'],
            self::valuesOf(Phase::class),
        );
        self::assertSame([], array_values(array_intersect(
            self::valuesOf(Phase::class),
            self::valuesOf(PositionPhase::class),
        )));
        self::assertSame([], array_values(array_intersect(
            self::namesOf(Phase::class),
            self::namesOf(PositionPhase::class),
        )));
    }

    public function testPortfolioStateNamesE4AsWhatFillsIt(): void
    {
        $doc = (string) (new \ReflectionEnumBackedCase(PositionPhaseCondition::class, 'PortfolioState'))
            ->getDocComment();

        self::assertStringContainsString('E4', $doc);
        self::assertStringContainsString('un Play servi dont les préconditions tiennent', $doc);
    }

    public function testOvertimeCarriesItsThreeConsequencesInWords(): void
    {
        $doc = (string) (new \ReflectionEnumBackedCase(PositionPhase::class, 'Overtime'))->getDocComment();

        self::assertStringContainsString('horizon est forcé à deux tours', $doc);
        self::assertStringContainsString('ModeParameters::winningLead()', $doc);
        self::assertStringContainsString('bornée par l\'horizon', $doc);
    }

    /**
     * Aucun nombre : hors docblocks, commentaires et `declare(strict_types=1)`, les deux types ne portent aucun
     * littéral numérique (RFT-IA-006) — les valeurs de l'overtime sont des paramètres du mode.
     */
    public function testNoNumericLiteral(): void
    {
        foreach (['PositionPhase', 'PositionPhaseCondition'] as $type) {
            $literals = [];
            $source = (string) file_get_contents(self::SOURCES . '/' . $type . '.php');
            $source = str_replace('declare(strict_types=1);', '', $source);
            foreach (token_get_all($source) as $token) {
                if (is_array($token) && in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                    $literals[] = $token[1];
                }
            }
            self::assertSame([], $literals, $type);
        }
    }

    /**
     * @param class-string<\BackedEnum> $enum
     *
     * @return list<int|string>
     */
    private static function valuesOf(string $enum): array
    {
        return array_values(array_map(
            static fn (\ReflectionEnumBackedCase $case): int|string => $case->getBackingValue(),
            (new \ReflectionEnum($enum))->getCases(),
        ));
    }

    /**
     * @param class-string<\UnitEnum> $enum
     *
     * @return list<string>
     */
    private static function namesOf(string $enum): array
    {
        return array_values(array_map(
            static fn (\ReflectionEnumUnitCase $case): string => $case->getName(),
            (new \ReflectionEnum($enum))->getCases(),
        ));
    }
}
