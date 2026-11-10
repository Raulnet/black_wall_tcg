<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StockReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermNature;
use PHPUnit\Framework\TestCase;

/**
 * **`StockReader`** (task E3/2.1) — les huit stocks en différence moi moins lui depuis `PublicFacts`, une Might non
 * servie rendue `unavailable` et jamais `0`, et `flat()` qui somme les lieux sans jamais écrire une lecture absente.
 *
 * La fixture, à deux champs, construite à la main :
 *
 * | | siège 0 | siège 1 |
 * |---|---|---|
 * | points, main | 3, 5 | 1, 7 |
 * | Base | `a1` (2) | `b1` (5), `b2` (1) |
 * | champ 0 | `a2` (3), `a3` (1), un Gear déployé | `b3` (6), une carte cachée |
 * | champ 1 | `a4` (4), une carte cachée | — |
 */
final class StockReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/StockReader.php';

    public function testEachStockIsMyCountMinusHisAtEachPlace(): void
    {
        self::assertSame([
            'points' => 2,
            'hand' => -2,
            'might' => -2,
            'base_units' => -1,
            'battlefield_units:0' => 1,
            'battlefield_might:0' => -2,
            'battlefield_hidden:0' => -1,
            'battlefield_deployed_gear:0' => 1,
            'battlefield_units:1' => 1,
            'battlefield_might:1' => 4,
            'battlefield_hidden:1' => 1,
            'battlefield_deployed_gear:1' => 0,
        ], $this->values((new StockReader())->read($this->facts(), 0)));
    }

    public function testTheOtherSeatReadsTheOppositeDifference(): void
    {
        $reader = new StockReader();
        $mine = $this->values($reader->read($this->facts(), 0));
        $his = $this->values($reader->read($this->facts(), 1));

        foreach ($mine as $name => $value) {
            self::assertIsInt($value, $name);
            self::assertSame(-$value, $his[$name], $name);
        }
    }

    public function testEveryTermIsANamedStockOnTheDifferenceScale(): void
    {
        $terms = (new StockReader())->read($this->facts(), 0);

        foreach ($terms as $name => $term) {
            self::assertSame($name, $term->name);
            self::assertSame(TermStatus::Measured, $term->status, $name);
            self::assertSame('difference', $term->scale, $name);
            $prefix = strstr($name, EvaluationTerm::SUFFIX_SEPARATOR, true);
            $case = EvaluationTerm::from(false === $prefix ? $name : $prefix);
            self::assertSame(TermNature::Stock, $case->nature(), $name);
            self::assertSame($case->perPlace(), false !== $prefix, $name);
        }
        // les huit stocks, et aucun autre terme
        $stocks = array_filter(
            EvaluationTerm::cases(),
            static fn (EvaluationTerm $c): bool => TermNature::Stock === $c->nature(),
        );
        self::assertCount(\count($stocks), array_unique(array_map(
            static fn (string $n): string => explode(EvaluationTerm::SUFFIX_SEPARATOR, $n)[0],
            array_keys($terms),
        )));
    }

    public function testAMightNotServedIsUnavailableAndNeverZero(): void
    {
        $terms = (new StockReader())->read($this->facts(['a4' => null]), 0);

        foreach (['might', 'battlefield_might:1'] as $name) {
            self::assertSame(TermStatus::Unavailable, $terms[$name]->status, $name);
            self::assertNull($terms[$name]->value, $name);
            self::assertSame(StockReader::MIGHT_NOT_SERVED, $terms[$name]->reason, $name);
        }
        // le lieu où toutes les Might sont servies reste mesuré, et les autres stocks aussi
        self::assertSame(-2, $terms['battlefield_might:0']->value);
        self::assertSame(1, $terms['battlefield_units:1']->value);
        self::assertSame(-1, $terms['base_units']->value);
    }

    public function testAMightNotServedOnHisSideIsUnavailableToo(): void
    {
        $terms = (new StockReader())->read($this->facts([], ['b1' => null]), 0);

        self::assertSame(TermStatus::Unavailable, $terms['might']->status);
        // `b1` est en Base : aucun lieu n'est touché
        self::assertSame(TermStatus::Measured, $terms['battlefield_might:0']->status);
        self::assertSame(TermStatus::Measured, $terms['battlefield_might:1']->status);
    }

    public function testFlatSumsTheDifferencesOverThePlaces(): void
    {
        $reader = new StockReader();
        $terms = $reader->read($this->facts(), 0);

        self::assertSame([
            'base_units' => -1.0,
            'battlefield_units' => 2.0,
            'battlefield_might' => 2.0,
            'battlefield_hidden' => 0.0,
            'battlefield_deployed_gear' => 1.0,
        ], $reader->flat($terms));
        self::assertSame([], $reader->notAggregated($terms));
    }

    public function testFlatLeavesOutAKeyWithAnUnavailableTermAndSaysSo(): void
    {
        $reader = new StockReader();
        $terms = $reader->read($this->facts(['a4' => null]), 0);
        $flat = $reader->flat($terms);

        self::assertArrayNotHasKey('battlefield_might', $flat);
        self::assertSame(['battlefield_might'], $reader->notAggregated($terms));
        self::assertSame(2.0, $flat['battlefield_units']);
    }

    public function testFlatNeverWritesAZeroForAReadingThatIsNotThere(): void
    {
        $reader = new StockReader();
        $terms = [Term::measured('points', 2, 'difference'), Term::measured('battlefield_units:0', 1, 'difference')];

        self::assertSame(['battlefield_units' => 1.0], $reader->flat($terms));
        self::assertSame(
            ['base_units', 'battlefield_might', 'battlefield_hidden', 'battlefield_deployed_gear'],
            $reader->notAggregated($terms),
        );
    }

    public function testFlatRefusesANameThatIsNotAnEvaluationTerm(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new StockReader())->flat([Term::measured('on_board:0', 1, 'difference')]);
    }

    public function testASeatWithoutExactlyOneOpponentIsRefused(): void
    {
        $alone = new PublicFacts([0 => $this->seat(3, 5, [], [], [], [])], [], [], new PublicTurn(1, 0, 'main'), []);

        $this->expectException(\InvalidArgumentException::class);
        (new StockReader())->read($alone, 0);
    }

    public function testItImportsNothingOfGameOutsideDecisionNorAnythingOutsideTheEvaluationCore(): void
    {
        preg_match_all('/^use ([^;]+);/m', (string) file_get_contents(self::SOURCE), $uses);

        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        self::assertStringNotContainsString('function __construct', (string) file_get_contents(self::SOURCE));
    }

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

    /**
     * @param array<array-key, Term> $terms
     *
     * @return array<string, int|float|string|bool|null>
     */
    private function values(array $terms): array
    {
        return array_map(static fn (Term $term): int|float|string|bool|null => $term->value, $terms);
    }

    /**
     * @param array<string, ?int> $mine Might remplacées chez le siège 0
     * @param array<string, ?int> $his  Might remplacées chez le siège 1
     */
    private function facts(array $mine = [], array $his = []): PublicFacts
    {
        $zero = $this->seat(
            3,
            5,
            array_merge(['a1' => 2, 'a2' => 3, 'a3' => 1, 'a4' => 4], $mine),
            ['a2' => 0, 'a3' => 0, 'a4' => 1],
            [1],
            [0 => ['ogn-gear']],
        );
        $one = $this->seat(
            1,
            7,
            array_merge(['b1' => 5, 'b2' => 1, 'b3' => 6], $his),
            ['b3' => 0],
            [0],
            [],
        );

        return new PublicFacts(
            [0 => $zero, 1 => $one],
            ['ogn-field-a', 'ogn-field-b'],
            [],
            new PublicTurn(3, 0, 'main'),
            [0 => 1, 1 => 0],
        );
    }

    /**
     * @param array<string, ?int>      $might
     * @param array<string, int>       $placed
     * @param list<int>                $hidden
     * @param array<int, list<string>> $gear
     */
    private function seat(
        int $points,
        int $hand,
        array $might,
        array $placed,
        array $hidden,
        array $gear,
    ): SeatPublicFacts {
        $units = [];
        foreach ($placed as $instance => $at) {
            $units[$at][] = 'ogn-' . $instance;
        }

        return new SeatPublicFacts(
            $hand,
            30,
            8,
            [],
            [],
            [],
            [],
            [],
            [],
            $units,
            $hidden,
            $gear,
            0,
            $points,
            $might,
            [],
            $placed,
        );
    }
}
