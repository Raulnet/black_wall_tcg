<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\OvertimeRule;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\TestCase;

/**
 * Phase-3/E3 1.5 — les paramètres du mode, et les nombres de l'overtime vérifiés contre le règlement de TOURNOI.
 *
 * **Le test de règles habituel ne s'applique pas aux numéros 408** : `RULES_INDEX.md` et `RulebookNumbers` sont ceux
 * du règlement de JEU, et le règlement de tournoi n'a pas d'index. Chaque nombre se vérifie donc par motif sur SA
 * ligne (`^408\.2\.a\. .*three additional turns`), jamais par une lecture du document : la seule vérification
 * possible d'un document non indexé.
 */
final class ModeParametersTest extends TestCase
{
    private const TOURNAMENT = __DIR__ . '/../../../../src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md';
    private const SOURCES = __DIR__ . '/../../../../src/Plugin/Riftbound';

    /** Le mot qu'imprime la ligne du règlement, pour chaque nombre que `OvertimeRule` porte. */
    private const WORDS = [2 => 'two', 3 => 'three', 5 => 'five'];

    public function testTheDuelUnderTheStandardRule(): void
    {
        $parameters = ModeParameters::of(GameMode::Duel1v1);

        self::assertSame(8, $parameters->victoryScore);
        self::assertSame(2, $parameters->battlefieldCount);
        self::assertSame(2, $parameters->playerCount);
        self::assertSame(OvertimeRule::Standard408_2, $parameters->overtime);
        self::assertSame(3, $parameters->additionalTurns());
        self::assertSame(2, $parameters->winningLead());
        self::assertTrue($parameters->drawWhenUndecided());
        self::assertSame(2, $parameters->baseRuneIncome());
    }

    public function testTheSingleEliminationVariantIsASecondSetOfParameters(): void
    {
        $parameters = ModeParameters::of(GameMode::Duel1v1, OvertimeRule::SingleElimination408_4);

        self::assertSame(8, $parameters->victoryScore);
        self::assertSame(3, $parameters->additionalTurns());
        self::assertNull($parameters->winningLead());
        self::assertFalse($parameters->drawWhenUndecided());
        self::assertTrue($parameters->overtime->suddenDeathWhenTied());
        self::assertSame(5, $parameters->overtime->additionalTurnsInNewGame());
        self::assertNull(OvertimeRule::Standard408_2->additionalTurnsInNewGame());
        self::assertFalse(OvertimeRule::Standard408_2->suddenDeathWhenTied());
    }

    public function testTwoRulesNamedByTheirTournamentNumber(): void
    {
        self::assertSame(
            ['standard_408_2', 'single_elimination_408_4'],
            array_map(
                static fn (\ReflectionEnumBackedCase $case): int|string => $case->getBackingValue(),
                (new \ReflectionEnum(OvertimeRule::class))->getCases(),
            ),
        );
    }

    public function testEveryNumberIsTheOneItsTournamentLinePrints(): void
    {
        $standard = OvertimeRule::Standard408_2;
        $variant = OvertimeRule::SingleElimination408_4;

        self::assertNumberOnLine('408\.2\.a', '%s additional turns', $standard->additionalTurns());
        self::assertNumberOnLine('408\.2\.b', 'point lead of %s or more', (int) $standard->winningLead());
        self::assertNumberOnLine('408\.4\.c', '%s additional turns', $variant->additionalTurns());
        self::assertNumberOnLine('408\.4\.d', '%s additional turns', (int) $variant->additionalTurnsInNewGame());
    }

    public function testEveryOutcomeIsTheOneItsTournamentLineStates(): void
    {
        self::assertTrue(OvertimeRule::Standard408_2->drawWhenUndecided());
        self::assertPhraseOnLine('408\.2\.b', 'the game is a draw');
        self::assertPhraseOnLine('408\.2\.d', 'no new game is started');
        self::assertPhraseOnLine('408\.4', 'can be used');
        self::assertNull(OvertimeRule::SingleElimination408_4->winningLead());
        self::assertPhraseOnLine('408\.4\.c\.1', 'has the most points');
        self::assertTrue(OvertimeRule::SingleElimination408_4->suddenDeathWhenTied());
        self::assertPhraseOnLine('408\.4\.c\.3', 'continue to play until the next point is scored');
    }

    public function testEveryRuleCitedIsALineOfTheTournamentRules(): void
    {
        foreach (OvertimeRule::cases() as $rule) {
            foreach ($rule->rules() as $number) {
                self::assertSame(1, preg_match('/^' . preg_quote($number, '/') . '\. /m', self::tournament()), $number);
            }
        }
    }

    /**
     * 315.3.b, 431.4.a et 487.x sont des lignes du règlement de JEU : celles-là se vérifient par le test habituel. 487
     * n'a pas d'entrée dans `RULES_INDEX.md` — l'index range le Duel sous 486 (« 1v1 (Duel) »).
     */
    public function testTheModeAndTheBaseIncomeCiteTheGameRulebook(): void
    {
        foreach (['315.3.b', '431.4.a', '487.3', '487.4', '487.7'] as $number) {
            self::assertTrue(RulebookNumbers::existsInRulebook($number), $number);
        }
        foreach (['315', '431', '486'] as $parent) {
            self::assertContains($parent, RulebookNumbers::indexed());
        }
    }

    /**
     * RFT-IA-006 : les nombres de l'overtime ne s'écrivent QUE dans `OvertimeRule`. Aucun autre fichier du plugin ne
     * nomme une règle d'overtime ni ne cite `408.2` / `408.4` hors commentaire — l'indice lisible d'un second endroit.
     */
    public function testOnlyOvertimeRuleCitesTheOvertimeRules(): void
    {
        $citing = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::SOURCES));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $code = self::withoutComments((string) file_get_contents($file->getPathname()));
            if (preg_match('/standard_408_2|single_elimination_408_4|\b408\.[24]\b/', $code) === 1) {
                $citing[] = $file->getFilename();
            }
        }
        self::assertSame(['OvertimeRule.php'], $citing);
    }

    private static function assertNumberOnLine(string $number, string $phrase, int $value): void
    {
        self::assertArrayHasKey($value, self::WORDS, $number);
        self::assertPhraseOnLine($number, sprintf($phrase, self::WORDS[$value]));
    }

    private static function assertPhraseOnLine(string $number, string $phrase): void
    {
        $pattern = '/^' . $number . '\. .*' . preg_quote($phrase, '/') . '/m';
        self::assertSame(1, preg_match($pattern, self::tournament()), $number . ' : ' . $phrase);
    }

    private static function tournament(): string
    {
        return (string) file_get_contents(self::TOURNAMENT);
    }

    private static function withoutComments(string $code): string
    {
        $kept = '';
        foreach (token_get_all($code) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $kept .= is_array($token) ? $token[1] : $token;
        }

        return $kept;
    }
}
