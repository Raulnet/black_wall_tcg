<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ExpectedIncomeReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use PHPUnit\Framework\TestCase;

/**
 * **`ExpectedIncomeReader`** (task E3/2.3) — le revenu de base du mode + les sources comptées des permanents
 * publics ; le non lisible et le non classé comptés à part, jamais ajoutés.
 *
 * La classification de fixture, à la main :
 *
 * | Carte | Source(s) : déclencheur, forme, durabilité, condition | Verdict |
 * |---|---|---|
 * | `fx-seal` | `activated`, `power_domain`, `recurring`, `null` | comptée |
 * | `fx-honey` | `activated`, `power_universal`, `recurring`, `null` ; `activated`, `energy`, `recurring`, pointeur | comptée ; `unverifiable` |
 * | `fx-ornn` | `activated`, `power_universal`, `recurring`, `null`, restreinte | comptée |
 * | `fx-ksante` | `on_event`, `rune_ready`, `recurring`, `/abilities/2/trigger` | `unverifiable` |
 * | `fx-ursine` | `on_play`, `rune_exhausted`, `permanent`, `null` | ignorée |
 * | `fx-oneshot` | `on_event`, `energy`, `one_shot`, pointeur | ignorée |
 * | `fx-xp` | `on_awaken`, `xp`, `recurring`, `null` | ignorée |
 * | `fx-awaken` | `on_awaken`, `rune_exhausted`, `recurring`, `null` | comptée |
 * | `fx-static` | `static`, `rune_ready`, `permanent`, `null` | comptée |
 * | `fx-vanilla` | aucune (un effet `draw`) | classée, rien |
 * | `fx-blank` | aucune, aucun effet | non classée |
 *
 * Siège 0 : Base `fx-seal`, `fx-vanilla`, `fx-blank`, `fx-unknown` (absente) ; `fx-ksante` et `fx-ursine` au champ
 * 0 ; `fx-honey` déployé au champ 1 ; légende `fx-ornn` ; champion `fx-awaken` (Champion Zone : pas lu).
 * Siège 1 : Base `fx-awaken`, `fx-static`, `fx-xp` ; légende `fx-oneshot` ; une carte cachée au champ 0 ;
 * champion `fx-seal` (pas lu).
 */
final class ExpectedIncomeReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/ExpectedIncomeReader.php';

    public function testMySourcesAreCountedAndTheUnreadableAndUnclassifiedAreCountedApart(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $terms = (new ExpectedIncomeReader())->read($this->facts(), 0, $this->classification(), $mode);

        self::assertSame([
            'expected_income' => $mode->baseRuneIncome() + 3,
            'expected_income:unverifiable' => 2,
            'expected_income:unclassified' => 2,
            'expected_income:opponent' => $mode->baseRuneIncome() + 2,
            'expected_income:unverifiable:opponent' => 0,
            'expected_income:unclassified:opponent' => 0,
        ], array_map(static fn (Term $term): mixed => $term->value, $terms));
        foreach ($terms as $name => $term) {
            self::assertSame(TermStatus::Measured, $term->status, $name);
        }
        self::assertSame('runes', $terms['expected_income']->scale);
        self::assertSame('runes', $terms['expected_income:opponent']->scale);
        self::assertSame('count', $terms['expected_income:unverifiable']->scale);
        self::assertSame('count', $terms['expected_income:unclassified:opponent']->scale);
    }

    public function testTheTwoSeatsAreSymmetric(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $reader = new ExpectedIncomeReader();
        $mine = $reader->read($this->facts(), 0, $this->classification(), $mode);
        $his = $reader->read($this->facts(), 1, $this->classification(), $mode);

        foreach (['expected_income', 'expected_income:unverifiable', 'expected_income:unclassified'] as $name) {
            self::assertSame($mine[$name]->value, $his[$name . ':opponent']->value, $name);
            self::assertSame($mine[$name . ':opponent']->value, $his[$name]->value, $name);
        }
    }

    /** Sans permanent, le revenu est celui du mode — 315.3.b, lu de `ModeParameters`. */
    public function testAnEmptyBoardEarnsTheBaseIncomeOfTheMode(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $empty = new PublicFacts(
            [0 => $this->seat([], [], [], [], [], []), 1 => $this->seat([], [], [], [], [], [])],
            [],
            [],
            new PublicTurn(1, 0, 'main'),
            [],
        );

        $terms = (new ExpectedIncomeReader())->read($empty, 1, ClassificationSection::absent(), $mode);

        self::assertSame($mode->baseRuneIncome(), $terms['expected_income']->value);
        self::assertSame($mode->baseRuneIncome(), $terms['expected_income:opponent']->value);
        self::assertSame(0, $terms['expected_income:unclassified']->value);
    }

    /** Une section absente ne porte aucune carte : chaque permanent est non classé, rien n'est deviné. */
    public function testWithoutAClassificationEveryPermanentIsUnclassified(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $terms = (new ExpectedIncomeReader())->read($this->facts(), 0, ClassificationSection::absent(), $mode);

        self::assertSame($mode->baseRuneIncome(), $terms['expected_income']->value);
        self::assertSame(0, $terms['expected_income:unverifiable']->value);
        self::assertSame(8, $terms['expected_income:unclassified']->value);
        self::assertSame(4, $terms['expected_income:unclassified:opponent']->value);
    }

    public function testAStateWithoutExactlyOneOpponentIsRefused(): void
    {
        $alone = new PublicFacts([0 => $this->seat([], [], [], [], [], [])], [], [], new PublicTurn(1, 0, 'main'), []);

        $this->expectException(\InvalidArgumentException::class);
        $mode = ModeParameters::of(GameMode::Duel1v1);
        (new ExpectedIncomeReader())->read($alone, 0, ClassificationSection::absent(), $mode);
    }

    /** Rien de `Game\` hors `Game\Decision\` et `ModeParameters`, rien d'`Ast\` hors de la classification. */
    public function testItImportsOnlyTheDecisionTheModeTheClassificationAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);

        self::assertNotEmpty($uses[1]);
        self::assertContains('App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\ResourceSource', $uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Plugin\\\\Riftbound\\\\Game\\\\ModeParameters$'
                . '|Plugin\\\\Riftbound\\\\Ast\\\\Index\\\\Classification\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        $code = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $source);
        self::assertStringNotContainsString('Resources/Knowledge', (string) $code);
        self::assertStringNotContainsString('function __construct', $source);
    }

    /** Le revenu de base n'est jamais un `2` écrit : aucun littéral numérique hors `declare(strict_types=1)`. */
    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }

        self::assertSame([], $literals);
    }

    private function facts(): PublicFacts
    {
        return new PublicFacts(
            [
                0 => $this->seat(
                    ['fx-seal', 'fx-vanilla', 'fx-blank', 'fx-unknown'],
                    [0 => ['fx-ksante', 'fx-ursine']],
                    [1 => ['fx-honey']],
                    ['fx-ornn'],
                    ['fx-awaken'],
                    [],
                ),
                1 => $this->seat(['fx-awaken', 'fx-static', 'fx-xp'], [], [], ['fx-oneshot'], ['fx-seal'], [0]),
            ],
            ['fx-field-a', 'fx-field-b'],
            [],
            new PublicTurn(3, 0, 'main'),
            [0 => 0, 1 => null],
        );
    }

    /**
     * @param list<string>             $base
     * @param array<int, list<string>> $units
     * @param array<int, list<string>> $gear
     * @param list<string>             $legend
     * @param list<string>             $champion
     * @param list<int>                $hidden
     */
    private function seat(
        array $base,
        array $units,
        array $gear,
        array $legend,
        array $champion,
        array $hidden,
    ): SeatPublicFacts {
        return new SeatPublicFacts(
            4,
            30,
            8,
            [],
            [],
            $base,
            [],
            $champion,
            $legend,
            $units,
            $hidden,
            $gear,
            0,
            0,
            [],
            [],
            [],
        );
    }

    private function classification(): ClassificationSection
    {
        $null = null;
        $pointer = '/abilities/2/condition';
        $cards = [
            'fx-seal' => [['activated', 'power_domain', 'recurring', $null, 'none']],
            'fx-honey' => [
                ['activated', 'power_universal', 'recurring', $null, 'none'],
                ['activated', 'energy', 'recurring', $pointer, 'none'],
            ],
            'fx-ornn' => [['activated', 'power_universal', 'recurring', $null, 'named_type']],
            'fx-ksante' => [['on_event', 'rune_ready', 'recurring', '/abilities/2/trigger', 'none']],
            'fx-ursine' => [['on_play', 'rune_exhausted', 'permanent', $null, 'none']],
            'fx-oneshot' => [['on_event', 'energy', 'one_shot', '/abilities/0/trigger', 'none']],
            'fx-xp' => [['on_awaken', 'xp', 'recurring', $null, 'none']],
            'fx-awaken' => [['on_awaken', 'rune_exhausted', 'recurring', $null, 'none']],
            'fx-static' => [['static', 'rune_ready', 'permanent', $null, 'none']],
            'fx-vanilla' => [],
            'fx-blank' => [],
        ];
        $entries = [];
        foreach ($cards as $cardId => $sources) {
            $effects = 'fx-vanilla' === $cardId
                ? [['family' => 'draw', 'cadence' => 'one_shot', 'side' => 'self', 'speed' => 'action']]
                : [];
            $entries[$cardId] = [
                'cardId' => $cardId,
                'publicCode' => strtoupper($cardId),
                'energy' => 2,
                'power' => null,
                'might' => null,
                'effects' => $effects,
                'resources' => array_map(
                    static fn (array $s): array => array_combine(
                        ['trigger', 'form', 'durability', 'condition', 'restriction'],
                        $s,
                    ),
                    $sources,
                ),
                'replaceablePower' => 'none',
                'championTag' => null,
            ];
        }
        $content = ['cards' => $entries, 'unclassified' => ['fx-blank']];
        $section = ['version' => (string) ClassificationVersion::fromSection('1.3', $content)] + $content;

        return ClassificationSection::fromArray($section, '1.3');
    }
}
