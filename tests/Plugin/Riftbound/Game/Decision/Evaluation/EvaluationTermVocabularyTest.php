<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluatorVersion;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermInput;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermNature;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.8 — le vocabulaire fermé des termes de l'évaluateur (guideline §6.1, §6.2) et sa version (§10). Aucun
 * lecteur : ce test tient la liste contre la guideline, les fiches, les règles et la frontière RFT-IA-004.
 */
final class EvaluationTermVocabularyTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../../..';

    private const SOURCES = self::ROOT . '/src/Plugin/Riftbound/Game/Decision/Evaluation';

    /**
     * La liste recopiée de `docs/guideline-ia-coach.md`, une entrée par mention : la LIGNE du document, le mot tel
     * qu'il y est écrit, le cas qui le porte.
     *
     * - l. 217, §6.1 Stocks : « points ; cartes en main ; Might ; présence en base ; par champ de bataille : unités,
     *   Might engagée, carte cachée (811), équipement déployé (830) » ;
     * - l. 218, §6.1 Flux : « revenu de runes, cartes piochées, points, Might posée par tour ; revenu attendu au
     *   prochain tour (2 + ramp visible) » ;
     * - l. 219, §6.1 Termes de système : « souplesse |D(S)| ; pression ; inévitabilité ; qualité de main ; carte
     *   active / latente / morte ; classe de réalisation et convertibilité ; retard de reconstruction ; tempo de points
     *   N(s) ; phase ; alignement ; largeur de plage ; dégât au plan » ;
     * - l. 227 → 236, §6.2 : souplesse, pression, inévitabilité, qualité de main, carte active / latente / morte, classe
     *   de réalisation et convertibilité, retard de reconstruction, tempo de points N(s), alignement, largeur de plage
     *   et dégât au plan (`A(S)` et `D(S)` y sont des définitions, pas des termes : seule la souplesse `|D(S)|` en est
     *   un).
     *
     * @var list<array{int, string, string}>
     */
    private const GUIDELINE = [
        [217, 'points', 'points'],
        [217, 'cartes en main', 'hand'],
        [217, 'Might', 'might'],
        [217, 'présence en base', 'base_units'],
        [217, 'unités', 'battlefield_units'],
        [217, 'Might engagée', 'battlefield_might'],
        [217, 'carte cachée (811)', 'battlefield_hidden'],
        [217, 'équipement déployé (830)', 'battlefield_deployed_gear'],
        [218, 'revenu de runes', 'rune_income'],
        [218, 'cartes piochées', 'cards_drawn'],
        [218, 'points', 'points_flow'],
        [218, 'Might posée par tour', 'might_placed'],
        [218, 'revenu attendu au prochain tour', 'expected_income'],
        [219, 'souplesse', 'flexibility'],
        [219, 'pression', 'pressure'],
        [219, 'inévitabilité', 'inevitability'],
        [219, 'qualité de main', 'hand_quality'],
        [219, 'carte active / latente / morte', 'card_status'],
        [219, 'classe de réalisation', 'realisation_class'],
        [219, 'convertibilité', 'convertibility'],
        [219, 'retard de reconstruction', 'rebuild_delay'],
        [219, 'tempo de points `N(s)`', 'turns_to_victory'],
        [219, 'tempo de points `N(s)`', 'point_tempo'],
        [219, 'phase', 'position_phase'],
        [219, 'alignement', 'alignment'],
        [219, 'largeur de plage', 'range_width'],
        [219, 'dégât au plan', 'plan_damage'],
        [227, 'Souplesse', 'flexibility'],
        [228, 'Pression', 'pressure'],
        [229, 'Inévitabilité', 'inevitability'],
        [230, 'Qualité de main', 'hand_quality'],
        [231, 'Carte active / latente / morte', 'card_status'],
        [232, 'Classe de réalisation', 'realisation_class'],
        [232, 'convertibilité', 'convertibility'],
        [233, 'Retard de reconstruction', 'rebuild_delay'],
        [234, 'Tempo de points', 'turns_to_victory'],
        [234, 'Tempo de points', 'point_tempo'],
        [235, 'Alignement', 'alignment'],
        [236, 'Largeur de plage', 'range_width'],
        [236, 'dégât au plan', 'plan_damage'],
    ];

    public function testEightStocksFiveFlowsFourteenSystemTerms(): void
    {
        $count = [];
        foreach (EvaluationTerm::cases() as $term) {
            $count[$term->nature()->value] = ($count[$term->nature()->value] ?? 0) + 1;
        }

        self::assertSame(['stock' => 8, 'flow' => 5, 'system' => 14], $count);
        self::assertSame(['stock', 'flow', 'system'], self::valuesOf(TermNature::class));
    }

    /** Chaque mention recopiée est bien sur sa ligne de la guideline : la liste ne s'invente pas. */
    public function testEveryCopiedMentionStandsOnItsGuidelineLine(): void
    {
        $lines = file(self::ROOT . '/docs/guideline-ia-coach.md', FILE_IGNORE_NEW_LINES);
        self::assertIsArray($lines);
        foreach (self::GUIDELINE as [$line, $mention, $value]) {
            self::assertStringContainsString($mention, $lines[$line - 1], $value . ' l. ' . $line);
        }
        self::assertStringStartsWith('| **Stocks**', $lines[216]);
        self::assertStringStartsWith('| **Flux**', $lines[217]);
        self::assertStringStartsWith('| **Termes de système**', $lines[218]);
        self::assertSame('### 6.2 Les termes de système, en une ligne chacun', $lines[224]);
    }

    /** Chaque terme de §6.1 et §6.2 a un cas, et aucun cas n'est hors de la guideline. */
    public function testTheGuidelineListAndTheCasesAreTheSame(): void
    {
        $fromGuideline = array_values(array_unique(array_column(self::GUIDELINE, 2)));
        sort($fromGuideline);

        self::assertSame($fromGuideline, self::sortedValues());
    }

    /** La table `#la-liste` du docblock de l'enum nomme exactement les cas, dans leur ordre. */
    public function testTheDocblockTableNamesEveryCaseInOrder(): void
    {
        $doc = (string) (new \ReflectionEnum(EvaluationTerm::class))->getDocComment();
        preg_match_all('/^ \* \| `([a-z_]+)` \| (stock|flow|system) \|/m', $doc, $rows, PREG_SET_ORDER);

        self::assertSame(
            array_map(static fn (EvaluationTerm $t): array => [$t->value, $t->nature()->value], EvaluationTerm::cases()),
            array_map(static fn (array $row): array => [$row[1], $row[2]], $rows),
        );
    }

    public function testEverySheetIsAStudySheetThatExists(): void
    {
        foreach (EvaluationTerm::cases() as $term) {
            $path = self::ROOT . '/docs/etude/fiches/' . $term->sheet() . '.md';
            self::assertFileExists($path, $term->value);
        }
    }

    /**
     * La règle d'un stock EST celle de la `StateReading` de même nom, et c'est une ligne du règlement ; les règles
     * mères indexées le sont (106, 109 et 194 n'ont pas d'entrée dans `RULES_INDEX.md`, forme de la 1.2).
     */
    public function testEveryStockRuleIsItsStateReadingRule(): void
    {
        $stocks = self::ofNature(TermNature::Stock);
        self::assertSame(
            array_map(static fn (StateReading $r): string => $r->value, StateReading::cases()),
            array_map(static fn (EvaluationTerm $t): string => $t->value, $stocks),
        );
        foreach ($stocks as $term) {
            $rule = (string) $term->rule();
            self::assertSame(StateReading::from($term->value)->rule(), $rule, $term->value);
            self::assertTrue(RulebookNumbers::existsInRulebook($rule), $rule);
        }
        foreach (['108', '143', '811', '830'] as $parent) {
            self::assertContains($parent, RulebookNumbers::indexed());
        }
        foreach ([TermNature::Flow, TermNature::System] as $nature) {
            foreach (self::ofNature($nature) as $term) {
                self::assertNull($term->rule(), $term->value);
                self::assertNull($term->reading(), $term->value);
            }
        }
    }

    /** RFT-IA-004 par construction : ce que chaque nature a le droit de lire. */
    public function testTheBoundaryIsHeldByTheInputs(): void
    {
        foreach (EvaluationTerm::cases() as $term) {
            $inputs = $term->inputs();
            self::assertSame(array_values(array_unique($inputs, SORT_REGULAR)), $inputs, $term->value);
            self::assertSame(self::inEnumOrder($inputs), $inputs, $term->value);
            match ($term->nature()) {
                TermNature::Stock => self::assertSame([TermInput::Readings], $inputs, $term->value),
                TermNature::Flow => self::assertContains(TermInput::PublicHistory, $inputs, $term->value),
                TermNature::System => self::assertNotSame([TermInput::Readings], $inputs, $term->value),
            };
        }
        self::assertContains(TermInput::Knowledge, EvaluationTerm::ExpectedIncome->inputs());
        foreach ([EvaluationTerm::RuneIncome, EvaluationTerm::CardsDrawn, EvaluationTerm::PointsFlow,
            EvaluationTerm::MightPlaced] as $flow) {
            self::assertSame([TermInput::PublicHistory], $flow->inputs(), $flow->value);
        }
    }

    /** Aucune entrée ne nomme un poids, et aucune n'est un terme : le vocabulaire des entrées est fermé à huit. */
    public function testNoInputIsAWeightOrATerm(): void
    {
        $inputs = self::valuesOf(TermInput::class);

        self::assertSame([
            'readings', 'public_history', 'knowledge', 'deck_index', 'playbook', 'mode', 'decision_space',
            'response_audit',
        ], $inputs);
        self::assertNotContains('heuristic_weights', $inputs);
        foreach ($inputs as $input) {
            self::assertStringNotContainsString('weight', $input);
            self::assertNotContains($input, self::valuesOf(EvaluationTerm::class), $input);
        }
    }

    public function testScalesAreNativeAndNamed(): void
    {
        foreach (EvaluationTerm::cases() as $term) {
            $expected = match ($term->nature()) {
                TermNature::Stock => 'difference',
                TermNature::Flow => EvaluationTerm::ExpectedIncome === $term ? 'runes' : 'flow_class',
                TermNature::System => $term->scale(),
            };
            self::assertSame($expected, $term->scale(), $term->value);
            self::assertMatchesRegularExpression('/^[a-z_]+$/', $term->scale());
        }
        foreach (self::ofNature(TermNature::System) as $term) {
            self::assertNotContains($term->scale(), ['difference', 'flow_class'], $term->value);
        }
        self::assertSame('turns', EvaluationTerm::TurnsToVictory->scale());
        self::assertSame('phase', EvaluationTerm::PositionPhase->scale());
    }

    public function testThreeTermsAreDeferredAndNamedNeverOmitted(): void
    {
        $deferred = [];
        foreach (EvaluationTerm::cases() as $term) {
            if (null !== $term->deferredTo()) {
                $deferred[$term->value] = $term->deferredTo();
            }
        }

        self::assertSame(['plan_damage' => 'E5', 'realisation_class' => 'E4', 'convertibility' => 'E4'], $deferred);
    }

    /** Le lieu est un suffixe : seuls les quatre stocks `battlefield_*` se lisent par champ. */
    public function testOnlyTheFourBattlefieldStocksArePerPlace(): void
    {
        $perPlace = array_values(array_filter(
            EvaluationTerm::cases(),
            static fn (EvaluationTerm $term): bool => $term->perPlace(),
        ));

        self::assertSame(
            ['battlefield_units', 'battlefield_might', 'battlefield_hidden', 'battlefield_deployed_gear'],
            array_map(static fn (EvaluationTerm $t): string => $t->value, $perPlace),
        );
        foreach (EvaluationTerm::cases() as $term) {
            self::assertStringNotContainsString(EvaluationTerm::SUFFIX_SEPARATOR, $term->value);
        }
    }

    public function testEvaluatorVersionIsANonEmptyConstant(): void
    {
        self::assertNotSame('', (new \ReflectionClassConstant(EvaluatorVersion::class, 'CURRENT'))->getValue());
        self::assertFalse((new \ReflectionClass(EvaluatorVersion::class))->isInstantiable());
        $doc = (string) (new \ReflectionClass(EvaluatorVersion::class))->getDocComment();
        self::assertStringContainsString('par ADR', $doc);
        self::assertStringContainsString('SCHEMA_VERSION', $doc);
    }

    /**
     * Aucun nombre : hors docblocks, commentaires et `declare(strict_types=1)`, les quatre types ne portent aucun
     * littéral numérique — pas même un index de lieu, qui n'est qu'un suffixe du nom rendu (`#suffixes`).
     */
    public function testNoNumericLiteral(): void
    {
        foreach (['EvaluationTerm', 'TermNature', 'TermInput', 'EvaluatorVersion'] as $type) {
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

    /** @return list<string> */
    private static function sortedValues(): array
    {
        $values = array_map(static fn (EvaluationTerm $t): string => $t->value, EvaluationTerm::cases());
        sort($values);

        return $values;
    }

    /** @return list<EvaluationTerm> */
    private static function ofNature(TermNature $nature): array
    {
        return array_values(array_filter(
            EvaluationTerm::cases(),
            static fn (EvaluationTerm $term): bool => $nature === $term->nature(),
        ));
    }

    /**
     * @param list<TermInput> $inputs
     *
     * @return list<TermInput>
     */
    private static function inEnumOrder(array $inputs): array
    {
        return array_values(array_filter(
            TermInput::cases(),
            static fn (TermInput $input): bool => in_array($input, $inputs, true),
        ));
    }
}
