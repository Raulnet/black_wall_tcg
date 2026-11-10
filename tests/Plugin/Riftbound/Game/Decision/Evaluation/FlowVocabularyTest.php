<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Flow;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowWindow;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.3 — le vocabulaire d'un flux (guideline §6.1, `05-3-3` §8) : quatre flux, trois classes, deux genres de
 * fenêtre. Aucun service : ce test tient les comptes, les règles, les stocks et l'absence de tout seuil.
 */
final class FlowVocabularyTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation';

    public function testFourFlowsAndThreeClasses(): void
    {
        self::assertSame(['rune_income', 'cards_drawn', 'points', 'might_placed'], self::valuesOf(Flow::class));
        self::assertSame(['accelerating', 'stable', 'slowing'], self::valuesOf(FlowClass::class));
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
     * Chaque règle est une ligne du règlement (`^194\. `) ; celles dont la règle mère est une entrée de
     * `RULES_INDEX.md` le sont aussi — 194 et 303 n'y ont pas d'entrée.
     */
    public function testEveryFlowCitesRulesOfTheRulebook(): void
    {
        $expected = [
            'rune_income' => ['107', '303', '431'],
            'cards_drawn' => ['414'],
            'points' => ['194'],
            'might_placed' => ['143.2'],
        ];
        foreach (Flow::cases() as $flow) {
            self::assertSame($expected[$flow->value], $flow->rules(), $flow->value);
            foreach ($flow->rules() as $rule) {
                self::assertTrue(RulebookNumbers::existsInRulebook($rule), $rule);
            }
        }
        foreach (['107', '414', '143', '431'] as $parent) {
            self::assertContains($parent, RulebookNumbers::indexed());
        }
    }

    public function testEveryStockIsAPropertyOfSeatPublicFacts(): void
    {
        $facts = new \ReflectionClass(SeatPublicFacts::class);
        $stocks = [];
        foreach (Flow::cases() as $flow) {
            self::assertTrue($facts->hasProperty($flow->stock()), $flow->stock());
            self::assertTrue($facts->getProperty($flow->stock())->isPublic(), $flow->stock());
            $stocks[] = $flow->stock();
        }
        self::assertSame(['runes', 'handSize', 'points', 'unitMight'], $stocks);
    }

    public function testOneTurnWindowKeepsItsTwoRanks(): void
    {
        $window = FlowWindow::oneTurn(12, 20);

        self::assertSame('one_turn', $window->kind());
        self::assertSame([12, 20], $window->ranks);
        self::assertNull($window->playId);
        self::assertSame('one_turn', FlowWindow::oneTurn(7, 7)->kind());
    }

    public function testKeyTurnsWindowNamesItsPlay(): void
    {
        $window = FlowWindow::keyTurns('pressure-two-battlefields', [4, 9, 15]);

        self::assertSame('key_turns', $window->kind());
        self::assertSame([4, 9, 15], $window->ranks);
        self::assertSame('pressure-two-battlefields', $window->playId);
    }

    public function testOneTurnRefusesABackwardWindow(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('never runs backwards');

        FlowWindow::oneTurn(20, 12);
    }

    /** @return iterable<string, array{\Closure(): FlowWindow, string}> */
    public static function refusedWindows(): iterable
    {
        yield 'key turns backwards' => [static fn (): FlowWindow => FlowWindow::keyTurns('p', [9, 4]), 'backwards'];
        yield 'key turns empty' => [static fn (): FlowWindow => FlowWindow::keyTurns('p', []), 'at least one rank'];
        yield 'key turns unnamed' => [static fn (): FlowWindow => FlowWindow::keyTurns('', [4]), 'names the Play'];
        yield 'negative rank' => [static fn (): FlowWindow => FlowWindow::oneTurn(-1, 3), 'never negative'];
    }

    /** @param \Closure(): FlowWindow $build */
    #[\PHPUnit\Framework\Attributes\DataProvider('refusedWindows')]
    public function testRefusedWindows(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }

    /** Deux fenêtres ne se fondent jamais en une (`FlowWindow.php#deux-genres`). */
    public function testTwoWindowsNeverMerge(): void
    {
        self::assertFalse((new \ReflectionClass(FlowWindow::class))->hasMethod('merge'));
    }

    /**
     * Aucun seuil : hors docblocks, commentaires et `declare(strict_types=1)`, le seul littéral numérique admis dans
     * les trois types est `0` (RFT-IA-006). Les numéros de règle y sont des chaînes, jamais des nombres.
     */
    public function testNoNumericLiteralButZero(): void
    {
        foreach (['Flow', 'FlowClass', 'FlowWindow'] as $type) {
            $literals = [];
            $source = (string) file_get_contents(self::SOURCES . '/' . $type . '.php');
            $source = str_replace('declare(strict_types=1);', '', $source);
            foreach (token_get_all($source) as $token) {
                if (is_array($token) && in_array($token[0], [T_LNUMBER, T_DNUMBER], true) && '0' !== $token[1]) {
                    $literals[] = $token[1];
                }
            }
            self::assertSame([], $literals, $type);
        }
    }
}
