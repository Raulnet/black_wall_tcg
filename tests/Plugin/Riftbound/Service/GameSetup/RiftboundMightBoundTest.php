<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\MightComparison;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\MightBoundShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\UnreadableMightBound;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.9.b / 710 / 758.1 — une cible bornée par sa MIGHT** (task-101, tranche 1).
 *
 * ```
 * 355.9.b. … a unit is a valid target for a spell that refers to a … "unit with Might 4 or greater"
 *          only if it meets the appropriate criteria.
 * 710.     Units on the board are evaluated according to their CURRENT Might.
 * 758.1.   If a Game Object … otherwise becomes an illegal target for a spell or ability, after
 *          becoming its target and before it resolves, the spell or ability will mistarget on
 *          resolution.
 * ```
 *
 * <a id="les-deux-sens"></a>
 * ## Il tient les DEUX sens, et c'est ce qui le rend utile
 *
 * Un test qui n'affirmerait que le refus resterait vert si la borne écartait **toutes** les
 * candidates ; un test qui n'affirmerait que l'admission resterait vert si elle n'écartait
 * personne. Les deux moitiés sont donc écrites à chaque fois, sur le même plateau.
 *
 * <a id="pourquoi-la-relecture-compte"></a>
 * ## La 758.1 avait ZÉRO occupant, et cette borne est le premier
 *
 * `RiftboundTargetView` `#untargetable` le disait : les deux sources d'Untargetability du corpus
 * sont des passives que rien ne fait bouger entre le choix (355.15) et la résolution. Une Might, si
 * — un `+2 [M] this turn` la déplace —, donc c'est ce critère-là qui devait être relu et aucun
 * autre. Le troisième test est cette relecture, et il échouerait si la borne n'était lue qu'à
 * l'admission.
 */
final class RiftboundMightBoundTest extends KernelTestCase
{
    /** `Adaptatron` (ogn-056-298), une Unit de 3 [M] imprimés. */
    private const MIGHT_3 = 'ogn-056-298';

    /** `Ahri, Alluring` (ogn-066a-298), une Unit de 4 [M] imprimés. */
    private const MIGHT_4 = 'ogn-066a-298';

    /**
     * « *kill a unit at a battlefield with 3 [M] or less* » — la forme la plus fréquente du corpus
     * (`Sandshifter`, `Soul Harvest`), lue en CONSTANTE.
     */
    public function test_a_constant_bound_admits_the_unit_below_it_and_refuses_the_one_above(): void
    {
        $board = $this->boardWithTwoEnemyUnits();

        $legal = $this->view()->legalFor($board, 0, $this->boundedTo(3));

        self::assertSame(
            ['p1:three'],
            array_map(static fn (array $card): string => (string) $card['instanceId'], $legal),
            'rule 355.9.b : seule l’unité à 3 [M] tient sous « 3 [M] or less »',
        );
    }

    /** L'autre moitié : la borne montée à 4 admet les deux (`#les-deux-sens`). */
    public function test_the_same_bound_raised_admits_both(): void
    {
        $board = $this->boardWithTwoEnemyUnits();

        self::assertCount(2, $this->view()->legalFor($board, 0, $this->boundedTo(4)));
    }

    /**
     * **710 — la Might lue est la COURANTE, pas l'imprimée.** Un `+2 [M] this turn` posé sur
     * l'unité à 3 la fait sortir de la clause, sans qu'aucune carte ne change.
     */
    public function test_the_bound_reads_the_current_might_and_not_the_printed_one(): void
    {
        $board = $this->boardWithTwoEnemyUnits();
        $board->addActiveEffect(new ActiveEffect(
            null,
            'p1:three',
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            2,
            EffectDuration::ThisTurn,
        ));

        self::assertSame(
            [],
            $this->view()->legalFor($board, 0, $this->boundedTo(3)),
            'rule 710 : renforcée à 5, elle ne tient plus sous « 3 [M] or less »',
        );
    }

    /**
     * **359.3.f.1 — « *with less Might than me* »** : la borne nomme la SOURCE, dont la Might est
     * lue au même instant que celle de la candidate.
     */
    public function test_a_bound_relative_to_the_source_reads_the_source_might(): void
    {
        $board = $this->boardWithTwoEnemyUnits();
        $board->player(0)->base->add(new CardInstance('p0:source', self::MIGHT_4, 0, 0, ZoneId::Base));

        $requirement = new TargetRequirement(
            ['unit'],
            TargetController::Enemy,
            mightBound: new MightBound(MightComparison::LessThan, ofSource: true),
        );

        $legal = $this->view()->legalFor($board, 0, $requirement, 'p0:source');

        self::assertSame(
            ['p1:three'],
            array_map(static fn (array $card): string => (string) $card['instanceId'], $legal),
            'rule 359.3.f.1 : « moins que moi » se lit sur la source, qui a 4 [M]',
        );
    }

    /**
     * **359.3.f.2.a — une source introuvable n'admet AUCUNE candidate**, et c'est un aveu et non un
     * repli : sans référent, la comparaison n'a pas de réponse vraie.
     */
    public function test_a_relative_bound_without_a_source_admits_nobody(): void
    {
        $board = $this->boardWithTwoEnemyUnits();

        $requirement = new TargetRequirement(
            ['unit'],
            TargetController::Enemy,
            mightBound: new MightBound(MightComparison::LessThan, ofSource: true),
        );

        self::assertSame([], $this->view()->legalFor($board, 0, $requirement));
    }

    /**
     * **La grammaire ne lit QUE la Might**, et ce qu'elle refuse porte le nom de sa stat
     * ({@see MightBoundShape} `#jamais-un-cout`).
     */
    public function test_a_cost_comparison_is_refused_by_the_name_of_its_stat(): void
    {
        try {
            MightBoundShape::read(['statComparisons' => [self::comparison('energy_cost')]]);
            self::fail('une comparaison de COÛT ne doit pas être lue comme une borne de Might');
        } catch (UnreadableMightBound $refusal) {
            self::assertSame('statComparisons:energy_cost', $refusal->detail);
        }
    }

    /** Une POPULATION n'a aucun référent, donc une borne relative y est refusée par son nom. */
    public function test_a_population_refuses_a_relative_bound_by_its_name(): void
    {
        $comparison = self::comparison('might');
        $comparison['right'] = [
            'kind' => 'stat_ref',
            'stat' => 'might',
            'aggregation' => null,
            'of' => ['reference' => ['role' => 'self']],
        ];

        try {
            MightBoundShape::read(['statComparisons' => [$comparison]], relative: false);
            self::fail('une population ne peut pas comparer à un objet qu’elle ne reçoit pas');
        } catch (UnreadableMightBound $refusal) {
            self::assertSame('statComparisons:might:bound:relative', $refusal->detail);
        }
    }

    /** 708 — « *Mighty* » est exactement « Might ≥ 5 », et pas un prédicat de plus. */
    public function test_mighty_is_a_might_bound_of_five(): void
    {
        self::assertSame('greater_than_or_equal:5', MightBoundShape::mighty()->describe());
    }

    /** @return array<string, mixed> */
    private static function comparison(string $stat): array
    {
        return [
            'kind' => 'comparison',
            'operator' => 'less_than_or_equal',
            'left' => [
                'kind' => 'stat_ref',
                'stat' => $stat,
                'aggregation' => null,
                'of' => ['reference' => ['role' => 'filtered_object']],
            ],
            'right' => ['kind' => 'constant', 'amount' => 3],
        ];
    }

    private function boundedTo(int $bound): TargetRequirement
    {
        return new TargetRequirement(
            ['unit'],
            TargetController::Enemy,
            mightBound: new MightBound(MightComparison::AtMost, constant: $bound),
        );
    }

    private function view(): RiftboundTargetView
    {
        self::bootKernel();

        /** @var RiftboundTargetView $view */
        $view = self::getContainer()->get(RiftboundTargetView::class);

        return $view;
    }

    /** Deux unités adverses à la Base du siège 1 : 3 [M] et 4 [M] imprimés. */
    private function boardWithTwoEnemyUnits(): Boardgame
    {
        $board = Boardgame::newDuel('m-355-9-b', 'Alice', 'Bo', rngSeed: 101, firstPlayerIndex: 0);
        $board->player(1)->base->add(new CardInstance('p1:three', self::MIGHT_3, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:four', self::MIGHT_4, 1, 1, ZoneId::Base));

        return $board;
    }
}
