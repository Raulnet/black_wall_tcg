<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\OpponentPlanFamily;
use App\Plugin\Riftbound\Game\Decision\Belief\PlanHypothesis;
use App\Plugin\Riftbound\Game\Decision\Evaluation\RangeWidthReader;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\TestCase;

/**
 * `RangeWidthReader` (task E3/2.9) sur des Connaissances de fixture, la forme de `KnowledgeTest` (E1) : la case
 * `opponent_decklist` seule, ou aucune, et des hypothèses soutenues (une clef d'évidence) ou non (`unsupported()`).
 */
final class RangeWidthReaderTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/'
        . 'RangeWidthReader.php';

    public function testNarrowWhenOnlyOneHypothesisIsSupportedAndAnotherIsNot(): void
    {
        $terms = $this->read([OpponentPlanFamily::BattlefieldPressure]);

        self::assertSame(TermStatus::Measured, $terms['range_width']->status);
        self::assertSame(RangeWidthReader::NARROW, $terms['range_width']->value);
        self::assertSame('range_class', $terms['range_width']->scale);
        self::assertSame(1, $terms['range_width:supported']->value);
    }

    public function testWideWhenSeveralHypothesesAreSupported(): void
    {
        $terms = $this->read([OpponentPlanFamily::BattlefieldPressure, OpponentPlanFamily::DelayedCombo]);

        self::assertSame(RangeWidthReader::WIDE, $terms['range_width']->value);
        self::assertSame(2, $terms['range_width:supported']->value);
    }

    public function testWideWhenNoHypothesisIsLeftUnsupported(): void
    {
        self::assertSame(RangeWidthReader::WIDE, $this->read(OpponentPlanFamily::cases())['range_width']->value);

        $alone = $this->knowledge(true, [$this->supported(OpponentPlanFamily::LongTermResources)]);
        self::assertSame(RangeWidthReader::WIDE, (new RangeWidthReader())->read($alone)['range_width']->value);
    }

    /** `no_evidence` reste un aveu, jamais « étroite » — l'état de toute partie en E1. */
    public function testNoEvidenceWhenNoHypothesisIsSupported(): void
    {
        $terms = $this->read([]);

        self::assertSame(TermStatus::Unavailable, $terms['range_width']->status);
        self::assertSame(PlanHypothesis::NO_EVIDENCE, $terms['range_width']->reason);
        self::assertSame(0, $terms['range_width:supported']->value);
    }

    public function testOpponentDecklistNotCheckedComesFirstAndTheCompanionsStay(): void
    {
        $knowledge = $this->knowledge(false, [
            $this->supported(OpponentPlanFamily::BattlefieldPressure),
            PlanHypothesis::unsupported(OpponentPlanFamily::DelayedCombo),
        ]);
        $terms = (new RangeWidthReader())->read($knowledge);

        self::assertSame(TermStatus::Unavailable, $terms['range_width']->status);
        self::assertSame(RangeWidthReader::OPPONENT_DECKLIST_NOT_CHECKED, $terms['range_width']->reason);
        self::assertSame(1, $terms['range_width:supported']->value);
        self::assertArrayHasKey('range_width:hypotheses:battlefield_pressure', $terms);
        self::assertArrayHasKey('range_width:hypotheses:delayed_combo', $terms);

        $empty = (new RangeWidthReader())->read(Knowledge::empty());
        self::assertSame(RangeWidthReader::OPPONENT_DECKLIST_NOT_CHECKED, $empty['range_width']->reason);
    }

    /** Un compagnon par hypothèse : sa plausibilité recopiée (valeur, échelle, statut, raison). */
    public function testEachHypothesisPlausibilityIsRelayedUnderItsFamily(): void
    {
        $measured = new PlanHypothesis(
            OpponentPlanFamily::DelayedCombo,
            Term::measured(PlanHypothesis::PLAUSIBILITY, 'possible', 'plausibility_class'),
            ['fixture_key'],
        );
        $terms = (new RangeWidthReader())->read($this->knowledge(true, [
            $measured,
            PlanHypothesis::unsupported(OpponentPlanFamily::LongTermResources),
        ]));

        $combo = $terms['range_width:hypotheses:delayed_combo'];
        self::assertSame(TermStatus::Measured, $combo->status);
        self::assertSame('possible', $combo->value);
        self::assertSame('plausibility_class', $combo->scale);
        $resources = $terms['range_width:hypotheses:long_term_resources'];
        self::assertSame(TermStatus::Unavailable, $resources->status);
        self::assertSame(PlanHypothesis::NO_EVIDENCE, $resources->reason);
        self::assertSame(RangeWidthReader::NARROW, $terms['range_width']->value);
        self::assertCount(4, $terms);
        self::assertSame('count', $terms['range_width:supported']->scale);
    }

    /** Rien de `Game\` hors `Game\Decision\`, le Core d'évaluation ; aucun constructeur. */
    public function testItImportsOnlyTheDecisionAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        self::assertStringNotContainsString('function __construct', $source);
    }

    /** Aucun littéral numérique : « une seule » et « plusieurs » comparent des comptes entre eux (`#la-regle`). */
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
     * Les trois familles, celles de `$supported` soutenues par une clef d'évidence, la case cochée.
     *
     * @param list<OpponentPlanFamily> $supported
     *
     * @return array<string, Term>
     */
    private function read(array $supported): array
    {
        $plans = array_map(
            fn (OpponentPlanFamily $family): PlanHypothesis => \in_array($family, $supported, true)
                ? $this->supported($family)
                : PlanHypothesis::unsupported($family),
            OpponentPlanFamily::cases(),
        );

        return (new RangeWidthReader())->read($this->knowledge(true, $plans));
    }

    private function supported(OpponentPlanFamily $family): PlanHypothesis
    {
        return new PlanHypothesis(
            $family,
            Term::unavailable(PlanHypothesis::PLAUSIBILITY, PlanHypothesis::NO_EVIDENCE),
            ['fixture_key'],
        );
    }

    /** @param list<PlanHypothesis> $plans */
    private function knowledge(bool $decklist, array $plans): Knowledge
    {
        if (!$decklist) {
            return new Knowledge(InformationBoxes::forPlay(), opponentPlans: $plans);
        }

        return new Knowledge(
            InformationBoxes::forPlay(InformationBox::OpponentDecklist),
            opponentDecklist: new RiftboundDeckComposition([], 39, ['fury' => 12], 12),
            opponentPlans: $plans,
        );
    }
}
