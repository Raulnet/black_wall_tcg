<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\AnyOf;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\HandSizeIs;
use App\Plugin\Riftbound\Game\Effect\Condition\OpponentIsNearVictory;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\TotalMightIs;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Les trois COMPARAISONS de statistique**, et les deux compositions qui les assemblent.
 *
 * Chaque test isole un mot de la phrase qu'il tient, la discipline de {@see CountMatchesTest} :
 * « *your hand* » (108.7), « *your other units* » (740.1.a), « *total Might* » (142.4.b), « *within
 * 3 points* » (471.1).
 */
final class StatComparisonPredicatesTest extends TestCase
{
    private const UNIT = 'a-unit';

    /**
     * **108.7 — « *one or fewer cards in your hand* »** (`Loose Cannon`, ogn-301-298), et le compte
     * suit la main du siège INTERROGÉ.
     */
    public function test_hand_size_reads_the_asking_seat(): void
    {
        $game = $this->board();
        $predicate = new HandSizeIs(StatComparison::LessThanOrEqual, 1);

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null), 'une main vide est « une ou moins »');

        $game->player(0)->hand->add(new CardInstance('p0:h1', self::UNIT, 0, 0, ZoneId::Hand));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));

        $game->player(0)->hand->add(new CardInstance('p0:h2', self::UNIT, 0, 0, ZoneId::Hand));

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null));
        // 740.1.a — « *your* » est le siège interrogé, donc l'autre main répond encore vrai.
        self::assertTrue($predicate->isSatisfiedBy($game, 1, null));

        self::assertSame('108.7', $predicate->rule());
        self::assertSame('hand_size:less_than_or_equal:1', $predicate->label());
    }

    /**
     * **142.4.b — « *if your other units have total Might 5 or more* »** (`Kinkou Initiate`,
     * unl-097-219) : la somme des Might COURANTES, la source exclue.
     */
    public function test_total_might_sums_the_current_might_of_the_population(): void
    {
        $game = $this->boardWithABattlefield();
        $predicate = $this->totalMight(StatComparison::GreaterThanOrEqual, 5, excludes: true);

        $source = $this->unit('p0:source', 0);
        $game->battlefieldAt(0)->units->add($source);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, 'p0:source'), 'la source seule, exclue');

        $game->battlefieldAt(0)->units->add($this->unit('p0:a', 0));
        $game->battlefieldAt(0)->units->add($this->unit('p0:b', 0));

        // 2 unités × 3 de Might imprimée = 6 ≥ 5.
        self::assertTrue($predicate->isSatisfiedBy($game, 0, 'p0:source'));

        self::assertSame('142.4.b', $predicate->rule());
        self::assertSame('total_might:greater_than_or_equal:5', $predicate->label());
    }

    /**
     * **« *other* » retire la source de la SOMME**, exactement comme il la retire d'un compte —
     * sans quoi `Kinkou Initiate` se compterait elle-même.
     */
    public function test_other_excludes_the_source_from_the_sum(): void
    {
        $game = $this->boardWithABattlefield();
        $game->battlefieldAt(0)->units->add($this->unit('p0:source', 0));
        $game->battlefieldAt(0)->units->add($this->unit('p0:a', 0));

        // 2 × 3 = 6 sans exclusion, 3 avec.
        self::assertTrue(
            $this->totalMight(StatComparison::GreaterThanOrEqual, 6)->isSatisfiedBy($game, 0, 'p0:source'),
        );
        self::assertFalse(
            $this->totalMight(StatComparison::GreaterThanOrEqual, 6, excludes: true)
                ->isSatisfiedBy($game, 0, 'p0:source'),
        );
    }

    /**
     * **740.1.a — la somme ne compte que les unités du siège interrogé**, et l'adversaire ne
     * contribue jamais.
     */
    public function test_the_sum_is_relative_to_the_asking_seat(): void
    {
        $game = $this->boardWithABattlefield();
        $game->battlefieldAt(0)->units->add($this->unit('p1:a', 1));
        $game->battlefieldAt(0)->units->add($this->unit('p1:b', 1));

        $predicate = $this->totalMight(StatComparison::GreaterThanOrEqual, 5);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'ce sont les unités d’en face');
        self::assertTrue($predicate->isSatisfiedBy($game, 1, null));
    }

    /**
     * **471.1 — « *within 3 points of the Victory Score* »** : les deux nombres viennent du plateau,
     * la carte n'apporte que la distance ({@see OpponentIsNearVictory} `#une-distance-et-pas-un-seuil`).
     */
    public function test_an_opponent_near_the_victory_score(): void
    {
        $game = $this->board();
        $predicate = new OpponentIsNearVictory(3);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'personne n’a de point');

        // Le Duel se gagne à 8 (487), donc « à 3 points » commence à 5.
        $game->player(1)->addPoints($game->victoryScore - 4);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null));

        $game->player(1)->addPoints(1);

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));
        // Et c'est bien l'ADVERSAIRE qui est lu : le siège 1 regarde le siège 0, qui n'a rien.
        self::assertFalse($predicate->isSatisfiedBy($game, 1, null));

        self::assertSame('469.1', $predicate->rule());
        self::assertSame('opponent_near_victory:3', $predicate->label());
    }

    /**
     * **`AnyOf` est le « ou », et son vide est `false`** — l'erreur symétrique de celle d'`AllOf`,
     * et tout aussi silencieuse.
     */
    public function test_any_of_is_a_disjunction_and_refuses_to_be_empty(): void
    {
        $game = $this->board();
        $never = new HandSizeIs(StatComparison::GreaterThanOrEqual, 99);
        $always = new HandSizeIs(StatComparison::LessThanOrEqual, 99);

        self::assertFalse((new AnyOf([$never]))->isSatisfiedBy($game, 0, null));
        self::assertTrue((new AnyOf([$never, $always]))->isSatisfiedBy($game, 0, null));
        self::assertFalse((new AllOf([$never, $always]))->isSatisfiedBy($game, 0, null));

        // Le libellé distingue les deux sans qu'on ouvre le code.
        self::assertSame(
            'hand_size:greater_than_or_equal:99|hand_size:less_than_or_equal:99',
            (new AnyOf([$never, $always]))->label(),
        );

        $this->expectException(\LogicException::class);

        new AnyOf([]);
    }

    private function totalMight(
        StatComparison $comparison,
        int $quantity,
        bool $excludes = false,
    ): TotalMightIs {
        $printed = new DeclaredCharacteristics(
            typesByCardId: [self::UNIT => ['unit']],
            mightByCardId: [self::UNIT => 3],
        );

        return new TotalMightIs(
            new TargetRequirement(['unit'], TargetController::Friendly),
            $excludes,
            $comparison,
            $quantity,
            new BoardPopulation($printed),
            new LayersResolver($printed),
        );
    }

    private function unit(string $instanceId, int $controller): CardInstance
    {
        return new CardInstance($instanceId, self::UNIT, $controller, $controller, ZoneId::Battlefield);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-stat', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
    }

    private function boardWithABattlefield(): Boardgame
    {
        $game = $this->board();
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $game;
    }
}
