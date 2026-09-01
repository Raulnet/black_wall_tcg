<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Decision\Mulligan\AtLeastOnePlayableCardCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\TurnOnePlayability;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\Simulation\MulliganMeasurementRunner;
use PHPUnit\Framework\TestCase;

/**
 * The measurement, held to **deterministic** answers rather than statistical ones.
 *
 * A test that asserts a sampled rate lands near a computed one is a test that fails on somebody
 * else's Tuesday. The decks here are built so the criterion has one answer: every card payable, or
 * none of them. What is then checked is that the machinery reports it — the distribution of m, the
 * per-seat separation, the labels that make a value comparable — not that a random number behaved.
 */
final class MulliganMeasurementRunnerTest extends TestCase
{
    private const MAIN_DECK_SIZE = 39;

    /** Every card costs 1 with no Power, so two Runes always pay and the answer is exactly 1. */
    public function test_a_wholly_playable_deck_holds_a_play_in_every_run(): void
    {
        foreach ($this->measure($this->keepBoth(), runs: 40, cost: 1) as $m) {
            self::assertSame(1.0, $m->keepableSimulated, $m->side());
            self::assertSame(1.0, $m->keepableClosedForm, 'the closed form agrees exactly');
        }
    }

    /** Nothing costs less than nine, so no opening hand can play and the answer is exactly 0. */
    public function test_a_wholly_unplayable_deck_never_holds_a_play(): void
    {
        foreach ($this->measure($this->keepBoth(), runs: 40, cost: 9) as $m) {
            self::assertSame(0.0, $m->keepableSimulated, $m->side());
            self::assertSame(0.0, $m->keepableClosedForm);
        }
    }

    /** `keep` sets nothing aside, so the distribution has exactly one bucket. */
    public function test_keeping_gives_a_single_bucket_at_zero(): void
    {
        foreach ($this->measure($this->keepBoth(), runs: 25, cost: 1) as $m) {
            self::assertSame([0 => $m->runs], $m->setAsideDistribution, $m->side());
            self::assertSame(0.0, $m->meanSetAside());
        }
    }

    /**
     * The quantity no KPI can give: **m chosen rather than imposed**. On a deck nothing can play,
     * the policy sets aside its cap every time, so the mean is exactly two.
     */
    public function test_the_distribution_of_m_is_observed_not_imposed(): void
    {
        $policies = [0 => new UnplayableFirstTurnPolicy(), 1 => new UnplayableFirstTurnPolicy()];

        foreach ($this->measure($policies, runs: 30, cost: 9) as $m) {
            self::assertSame([2 => $m->runs], $m->setAsideDistribution, 'rule 117.1 caps it at two');
            self::assertSame(2.0, $m->meanSetAside());
        }
    }

    /** One block per seat, never a mean of the two — each has its own deck and its own policy. */
    public function test_each_seat_is_reported_separately_with_its_own_policy(): void
    {
        $policies = [0 => new KeepHandPolicy(), 1 => new DeclaredMulliganPolicy([0, 1])];
        $measurements = $this->measure($policies, runs: 12, cost: 1);

        foreach ($measurements as $m) {
            self::assertSame($m->seatIndex === 0 ? 'keep' : 'declared:0,1', $m->policyName);
            self::assertSame(
                $m->seatIndex === 0 ? [0 => $m->runs] : [2 => $m->runs],
                $m->setAsideDistribution,
                $m->side(),
            );
        }
    }

    /** Everything needed to reproduce a simulated value travels with it. */
    public function test_a_measurement_carries_its_policy_its_runs_and_its_seed(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 7, cost: 1, seed: 123);

        foreach ($measurements as $m) {
            self::assertSame(123, $m->baseSeed);
            self::assertNotSame('', $m->policyName);
            self::assertSame(sprintf('Test deck %d', $m->seatIndex), $m->deckName);
        }
        self::assertSame(7, array_sum(array_map(
            static fn ($m): int => $m->seatIndex === 0 ? $m->runs : 0,
            $measurements,
        )));
    }

    public function test_the_same_seed_and_policies_measure_identically(): void
    {
        $one = $this->measure($this->keepBoth(), runs: 20, cost: 1, seed: 5);
        $two = $this->measure($this->keepBoth(), runs: 20, cost: 1, seed: 5);

        self::assertEquals($one, $two);
    }

    /**
     * **Four measurements, not two**: each seat is reported on the play and on the draw
     * separately, because 485.7 makes them two different decision problems on one deck.
     */
    public function test_each_seat_is_measured_on_both_sides_of_the_turn_order(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 100, cost: 1);

        self::assertCount(4, $measurements);

        $sides = [];
        foreach ($measurements as $m) {
            $sides[] = [$m->seatIndex, $m->onThePlay];
            self::assertSame($m->onThePlay ? 2 : 3, $m->runesAtTurnOne(), 'rules 315.3.b and 485.7');
        }
        self::assertEqualsCanonicalizing([[0, true], [0, false], [1, true], [1, false]], $sides);
    }

    /** Rule 115 draws turn order per match: exactly one seat is on the play in each. */
    public function test_every_run_lands_on_exactly_one_side_per_seat(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 100, cost: 1);

        foreach ([0, 1] as $seat) {
            $forSeat = array_filter($measurements, static fn ($m): bool => $m->seatIndex === $seat);
            self::assertSame(100, array_sum(array_map(static fn ($m): int => $m->runs, $forSeat)));
        }
    }

    /**
     * The closed form is recomputed **on the matching side**, so the two answers stop disagreeing
     * about how many Runes turn 1 has. `onThePlay: false` is what makes KPI 11 count the extra
     * Rune of 485.7.
     */
    public function test_the_closed_form_is_taken_on_the_same_side(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 60, cost: 3);

        $onPlay = $this->pick($measurements, seat: 0, onThePlay: true);
        $onDraw = $this->pick($measurements, seat: 0, onThePlay: false);

        self::assertSame(0.0, $onPlay->keepableClosedForm, 'a 3-cost cannot be paid with two runes');
        self::assertSame(1.0, $onDraw->keepableClosedForm, 'with three it always can');
        self::assertSame(0.0, $onPlay->keepableSimulated);
        self::assertSame(1.0, $onDraw->keepableSimulated);
    }

    /**
     * @param list<\App\Plugin\Riftbound\Service\Simulation\MulliganMeasurement> $measurements
     */
    private function pick(array $measurements, int $seat, bool $onThePlay): \App\Plugin\Riftbound\Service\Simulation\MulliganMeasurement
    {
        foreach ($measurements as $m) {
            if ($m->seatIndex === $seat && $m->onThePlay === $onThePlay) {
                return $m;
            }
        }

        self::fail(sprintf('no measurement for seat %d %s the play', $seat, $onThePlay ? 'on' : 'off'));
    }

    /**
     * **Le siège adverse ne peut pas déplacer nos chiffres**, et la table croisée de l'étape 10 en
     * dépend entièrement : chacune de ses douze cases fixe la politique de l'adversaire, donc si
     * ce choix perturbait notre siège, la table entière comparerait des parties différentes en
     * croyant comparer des politiques.
     *
     * Le mécanisme est censé l'interdire — chaque opération nommée tire dans son propre flux
     * (`Boardgame::randomizerFor`), donc un mulligan adverse de deux cartes ne décale rien chez
     * nous. « Censé » n'est pas une mesure : ce test change la politique adverse et exige que la
     * mesure de notre siège soit **identique**, objet pour objet.
     *
     * **Il n'est cassable par aucune mutation d'une ligne, et c'est une information plutôt qu'une
     * faiblesse.** La propriété ne tient pas seulement au nom des flux : `RiftboundGameSetup` tire
     * les deux mains d'ouverture **avant** que le moindre mulligan soit décidé, donc la main de ce
     * siège est déjà une fonction pure de (graine, siège) quand l'adversaire choisit. Renommer un
     * flux ou partager celui du recyclage ne change donc rien — seul un **réordonnancement** du
     * setup le ferait, et c'est exactement ce que ce garde verrouille pour la suite.
     *
     * Le deck est mixte exprès. Sur un deck homogène, notre valeur vaut 0 ou 1 quoi qu'il arrive
     * et le test passerait sans rien prouver — c'est le garde qui passe sur le vide, le défaut que
     * l'étape 11 a traqué six fois.
     */
    public function test_the_opposing_seat_policy_cannot_move_this_seat_numbers(): void
    {
        // Notre siège mulligane lui aussi, pour que tout le chemin de rule 117 tourne des deux
        // côtés : un garde où seul l'adversaire creuse ne verrait pas un flux de recyclage partagé.
        $ours = new UnplayableFirstTurnPolicy();
        $whenTheyKeep = $this->measure([0 => $ours, 1 => new KeepHandPolicy()], runs: 200, cost: 1, secondCost: 9);
        $whenTheyDig = $this->measure([0 => $ours, 1 => new UnplayableFirstTurnPolicy()], runs: 200, cost: 1, secondCost: 9);

        // Le deck mixte discrimine : sans ça, comparer deux 1,0 ne dirait rien.
        $sample = $this->pick($whenTheyKeep, seat: 0, onThePlay: true);
        self::assertGreaterThan(0.0, $sample->keepableSimulated);
        self::assertLessThan(1.0, $sample->keepableSimulated);

        foreach ([true, false] as $onThePlay) {
            self::assertEquals(
                $this->pick($whenTheyKeep, seat: 0, onThePlay: $onThePlay),
                $this->pick($whenTheyDig, seat: 0, onThePlay: $onThePlay),
                'un mulligan adverse a déplacé notre siège',
            );
        }

        // Et l'adversaire, lui, a bien fait autre chose — sinon les deux passes seraient la même.
        self::assertNotEquals(
            $this->pick($whenTheyKeep, seat: 1, onThePlay: true)->setAsideDistribution,
            $this->pick($whenTheyDig, seat: 1, onThePlay: true)->setAsideDistribution,
        );
    }

    /**
     * @param array<int, MulliganPolicy> $policies
     *
     * @return list<\App\Plugin\Riftbound\Service\Simulation\MulliganMeasurement>
     */
    private function measure(array $policies, int $runs, int $cost, int $seed = 0, ?int $secondCost = null): array
    {
        $compositions = new RiftboundDeckCompositionBuilder();
        $profiler = new RiftboundRecursionProfiler(new RiftboundCardAstReader(sys_get_temp_dir()));

        $runner = new MulliganMeasurementRunner(
            new RiftboundGameSetup(
                $compositions,
                new MulliganViewFactory(),
                new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
                new Draw(),
            ),
            $compositions,
            new MulliganViewFactory(),
            new RiftboundResourceKpi(new Hypergeometric(), $profiler),
            new AtLeastOnePlayableCardCriterion(new TurnOnePlayability()),
        );

        return $runner->run(
            $this->buildDeck(0, $cost, $secondCost),
            $this->buildDeck(1, $cost, $secondCost),
            $policies,
            $runs,
            $seed,
        );
    }

    /** @return array<int, KeepHandPolicy> */
    private function keepBoth(): array
    {
        return [0 => new KeepHandPolicy(), 1 => new KeepHandPolicy()];
    }

    /**
     * @param int|null $secondCost quand il est donné, le main deck est **mixte** : un tiers de
     *                             cartes à ce second coût. Un deck homogène rend 0 ou 1 et ne peut
     *                             donc rien discriminer
     */
    private function buildDeck(int $suffix, int $cost, ?int $secondCost = null): Deck
    {
        $deck = (new Deck())
            ->setName("Test deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        $cheap = $secondCost === null ? self::MAIN_DECK_SIZE : 13;
        if ($secondCost !== null) {
            $this->add($deck, 'main', self::MAIN_DECK_SIZE - $cheap, "second-{$suffix}", 'fury', $secondCost);
        }

        $this->add($deck, 'main', $cheap, "main-{$suffix}", 'fury', $cost);
        $this->add($deck, 'rune', 12, "rune-fury-{$suffix}", 'fury');

        for ($i = 0; $i < 3; $i++) {
            $this->add($deck, 'battlefield', 1, "field-{$suffix}-{$i}");
        }

        $this->add($deck, 'legend', 1, "legend-{$suffix}");
        $this->add($deck, 'champion', 1, "champion-{$suffix}");

        return $deck;
    }

    private function add(
        Deck $deck,
        string $section,
        int $quantity,
        string $originId,
        ?string $domain = null,
        ?int $energy = null,
    ): void {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        $card->setEnergy($energy);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }

        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }
}
