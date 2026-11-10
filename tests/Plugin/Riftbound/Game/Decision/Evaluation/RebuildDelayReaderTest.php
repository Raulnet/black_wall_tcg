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
use App\Plugin\Riftbound\Game\Decision\Evaluation\RebuildDelayReader;
use PHPUnit\Framework\TestCase;

/**
 * **`RebuildDelayReader`** (task E3/2.6) — le retard de reconstruction adverse en classes `0` / `1` / `2_plus` et son
 * maximum connu `⌈C / R⌉`.
 *
 * La classification de fixture : `fx-two` (2 Energy), `fx-three` (3 Energy, 1 Power — le Power n'est pas compté),
 * `fx-seven` (7 Energy), `fx-free` (0 Energy), `fx-token` (sans Energy). Le siège 1 est l'adversaire ; ses runes
 * prêtes et son revenu sont posés par chaque test.
 */
final class RebuildDelayReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/RebuildDelayReader.php';

    private const DELAY = 'rebuild_delay';
    private const MAX = 'rebuild_delay:max';

    public function testNothingRemovedIsMeasuredZeroWhateverTheRunesAndTheIncome(): void
    {
        $terms = (new RebuildDelayReader())->read([], $this->facts(null), 1, $this->classification(), []);

        self::assertSame([self::DELAY, self::MAX], array_keys($terms));
        $this->assertMeasured('0', 'rebuild_class', $terms[self::DELAY]);
        $this->assertMeasured(0, 'turns', $terms[self::MAX]);
    }

    public function testClassZeroWhenTheReadyRunesCoverTheCost(): void
    {
        $terms = $this->read(['fx-three'], ready: 3, income: 2);

        $this->assertMeasured('0', 'rebuild_class', $terms[self::DELAY]);
        $this->assertMeasured(2, 'turns', $terms[self::MAX]);
    }

    public function testClassOneWhenTheFirstIncomeCoversTheCost(): void
    {
        $terms = $this->read(['fx-two', 'fx-three'], ready: 3, income: 2);

        $this->assertMeasured('1', 'rebuild_class', $terms[self::DELAY]);
        $this->assertMeasured(3, 'turns', $terms[self::MAX]);
    }

    public function testClassTwoPlusBeyondTheFirstIncomeAndNeverBeyondThePublishedMax(): void
    {
        $terms = $this->read(['fx-seven'], ready: 1, income: 2);

        $this->assertMeasured('2_plus', 'rebuild_class', $terms[self::DELAY]);
        $this->assertMeasured(4, 'turns', $terms[self::MAX]);
        // t = ⌈(7 − 1) / 2⌉ = 3 ≤ 4
        self::assertLessThanOrEqual($terms[self::MAX]->value, (int) ceil((7 - 1) / 2));
    }

    public function testAFreeCardIsCoveredAtOnce(): void
    {
        $terms = $this->read(['fx-free'], ready: 0, income: 2);

        $this->assertMeasured('0', 'rebuild_class', $terms[self::DELAY]);
        $this->assertMeasured(0, 'turns', $terms[self::MAX]);
    }

    public function testACardWithoutEnergyOrAbsentIsCostUnknown(): void
    {
        foreach ([['fx-two', 'fx-token'], ['fx-absent']] as $removed) {
            $terms = $this->read($removed, ready: 3, income: 2);
            $this->assertUnavailable('cost_unknown', $terms);
        }
    }

    public function testRuneStateNotServed(): void
    {
        $terms = (new RebuildDelayReader())->read(
            ['fx-two'],
            $this->facts(null),
            1,
            $this->classification(),
            $this->income(2),
        );

        $this->assertUnavailable('rune_state_not_served', $terms);
    }

    public function testIncomeUnavailableWhenAbsentUnmeasuredOrNegative(): void
    {
        $reader = new RebuildDelayReader();
        $name = 'expected_income:opponent';
        $cases = [
            'absent' => [],
            'unmeasured' => [$name => Term::unavailable($name, 'x')],
            'negative' => $this->income(-1),
            'mine only' => ['expected_income' => Term::measured('expected_income', 2, 'runes')],
        ];
        foreach ($cases as $terms) {
            $read = $reader->read(['fx-two'], $this->facts(1), 1, $this->classification(), $terms);
            $this->assertUnavailable('income_unavailable', $read);
        }
    }

    public function testNoIncomeIsTwoPlusWithAnUnavailableMaxAndNoDivisionByZero(): void
    {
        $terms = $this->read(['fx-three'], ready: 1, income: 0);
        $this->assertMeasured('2_plus', 'rebuild_class', $terms[self::DELAY]);
        self::assertSame(TermStatus::Unavailable, $terms[self::MAX]->status);
        self::assertSame('no_income', $terms[self::MAX]->reason);

        $covered = $this->read(['fx-three'], ready: 3, income: 0);
        $this->assertMeasured('0', 'rebuild_class', $covered[self::DELAY]);
        self::assertSame('no_income', $covered[self::MAX]->reason);
    }

    public function testTheOpponentSeatIsTheOneRead(): void
    {
        // le siège 0 n'a aucune rune prête, le siège 1 en a 3 : `fx-three` n'est couvert que chez le siège 1
        $reader = new RebuildDelayReader();
        $facts = $this->facts(3);
        $classification = $this->classification();
        $income = $this->income(2);
        $delay = static fn (int $seat): mixed => $reader->read(['fx-three'], $facts, $seat, $classification, $income)[
            self::DELAY
        ]->value;
        self::assertSame('0', $delay(1));
        self::assertSame('2_plus', $delay(0));
    }

    /** Rien de `Game\` hors `Game\Decision\`, ni d'`Ast\` hors `Ast\Index\Classification\` ; le Core. */
    public function testItImportsOnlyTheDecisionTheClassificationAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\'
                . '|Plugin\\\\Riftbound\\\\Ast\\\\Index\\\\Classification\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        self::assertStringNotContainsString('function __construct', $source);
    }

    /** Aucun littéral numérique : les classes sont des comparaisons à des grandeurs lues (`#les-classes`). */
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
     * @param list<string> $removed
     *
     * @return array<string, Term>
     */
    private function read(array $removed, int $ready, int $income): array
    {
        return (new RebuildDelayReader())->read(
            $removed,
            $this->facts($ready),
            1,
            $this->classification(),
            $this->income($income),
        );
    }

    /** @return array<string, Term> */
    private function income(int $runes): array
    {
        $name = 'expected_income:opponent';

        return [
            'expected_income' => Term::measured('expected_income', 9, 'runes'),
            $name => Term::measured($name, $runes, 'runes'),
        ];
    }

    private function assertMeasured(int|string $value, string $scale, Term $term): void
    {
        self::assertSame(TermStatus::Measured, $term->status, $term->name);
        self::assertSame($value, $term->value, $term->name);
        self::assertSame($scale, $term->scale, $term->name);
    }

    /** @param array<string, Term> $terms */
    private function assertUnavailable(string $reason, array $terms): void
    {
        self::assertSame([self::DELAY, self::MAX], array_keys($terms));
        foreach ($terms as $term) {
            self::assertSame(TermStatus::Unavailable, $term->status, $term->name);
            self::assertSame($reason, $term->reason, $term->name);
        }
    }

    /** Le siège 1 a quatre runes, dont `$ready` prêtes (`null` : état non servi) ; le siège 0 n'en a aucune prête. */
    private function facts(?int $ready): PublicFacts
    {
        $runes = ['r1', 'r2', 'r3', 'r4'];
        $states = [];
        foreach ($runes as $i => $rune) {
            $states[$rune] = null === $ready ? null : ($i < $ready ? 'ready' : 'exhausted');
        }

        return new PublicFacts(
            [
                0 => $this->seat($runes, array_fill_keys($runes, 'exhausted')),
                1 => $this->seat($runes, $states),
            ],
            ['fx-field-a', 'fx-field-b'],
            [],
            new PublicTurn(3, 0, 'main'),
            [0 => null, 1 => null],
        );
    }

    /**
     * @param list<string>                            $runes
     * @param array<string, 'ready'|'exhausted'|null> $states
     */
    private function seat(array $runes, array $states): SeatPublicFacts
    {
        return new SeatPublicFacts(4, 30, 8, [], [], [], $runes, [], [], [], [], [], 0, 0, [], $states, []);
    }

    private function classification(): ClassificationSection
    {
        $cards = ['fx-two' => [2, null], 'fx-three' => [3, 1], 'fx-seven' => [7, null], 'fx-free' => [0, null],
            'fx-token' => [null, null]];
        $entries = [];
        foreach ($cards as $cardId => [$energy, $power]) {
            $entries[$cardId] = [
                'cardId' => $cardId,
                'publicCode' => strtoupper($cardId),
                'energy' => $energy,
                'power' => $power,
                'might' => 2,
                'effects' => [],
                'resources' => [],
                'replaceablePower' => 'none',
                'championTag' => null,
            ];
        }
        $content = ['cards' => $entries, 'unclassified' => array_keys($cards)];
        $section = ['version' => (string) ClassificationVersion::fromSection('1.3', $content)] + $content;

        return ClassificationSection::fromArray($section, '1.3');
    }
}
