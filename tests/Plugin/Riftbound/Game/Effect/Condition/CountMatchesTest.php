<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\CountComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\CountMatches;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitExists;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **« *If you control two or more gear…* »** — un COMPTE sur le Board, confronté à un nombre.
 *
 * Chaque test isole **un mot** de la phrase, la discipline d'{@see UnitExistsTest} : « *you
 * control* » (740.1.a), « *two or more* » (le déterminant), « *gear* » (355.9.a), « *other* »
 * (l'exclusion du sujet).
 */
final class CountMatchesTest extends TestCase
{
    private const UNIT = 'a-unit';

    private const GEAR = 'a-gear';

    /** « *two or more gear* » — la forme de `Dropboarder` (sfd-072-221). */
    public function test_at_least_counts_up_to_the_threshold(): void
    {
        $game = $this->board();
        $predicate = $this->matcher(CountComparison::AtLeast, 2, ['gear']);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'zéro gear');

        $game->player(0)->base->add($this->object('p0:g1', 0, self::GEAR));

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'un seul');

        $game->player(0)->base->add($this->object('p0:g2', 0, self::GEAR));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));

        $game->player(0)->base->add($this->object('p0:g3', 0, self::GEAR));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null), '« au moins » ne plafonne pas');
    }

    /** « *exactly one other unit* » — un compte EXACT redevient faux quand il est dépassé. */
    public function test_exactly_is_false_on_both_sides(): void
    {
        $game = $this->board();
        $predicate = $this->matcher(CountComparison::Exactly, 1, ['unit']);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'zéro');

        $game->player(0)->base->add($this->object('p0:u1', 0));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));

        $game->player(0)->base->add($this->object('p0:u2', 0));

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'deux, ce n’est plus « exactement un »');
    }

    /**
     * **« *4 or fewer runes* »** (`Protective Sands`, ven-162-166) — `at_most` est le seul des trois
     * qu'un Board VIDE satisfasse, et c'est ce qui rend l'aveu de `BoardPopulation` nécessaire.
     */
    public function test_at_most_is_satisfied_by_an_empty_board(): void
    {
        self::assertTrue(
            $this->matcher(CountComparison::AtMost, 4, ['rune'])->isSatisfiedBy($this->board(), 0, null),
        );
    }

    /**
     * **431.1 — une rune channelée vit à la BASE**, donc elle se compte par le balayage du Board et
     * jamais par un prédicat de zone à part ({@see \App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape}
     * `#les-runes-passent-par-le-board`).
     */
    public function test_runes_are_counted_by_the_board_sweep(): void
    {
        $game = $this->board();
        $predicate = $this->matcher(CountComparison::AtLeast, 2, ['rune']);

        for ($i = 0; $i < 2; ++$i) {
            $game->player(0)->base->add(new CardInstance('p0:r' . $i, 'a-rune', 0, 0, ZoneId::Base));
        }

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));

        // Une rune de l'adversaire ne compte pas pour « *you* control » (740.1.a).
        self::assertFalse($predicate->isSatisfiedBy($game, 1, null));
    }

    /**
     * **« *other* »** — la source sort de la population, sans quoi `Patched Porobot` (« *3 or more
     * other gear* ») se compterait lui-même ({@see CountMatches} `#other`).
     */
    public function test_other_excludes_the_subject(): void
    {
        $game = $this->board();
        $game->player(0)->base->add($this->object('p0:source', 0, self::GEAR));
        $game->player(0)->base->add($this->object('p0:g2', 0, self::GEAR));

        self::assertTrue(
            $this->matcher(CountComparison::AtLeast, 2, ['gear'])->isSatisfiedBy($game, 0, 'p0:source'),
        );
        self::assertFalse(
            $this->matcher(CountComparison::AtLeast, 2, ['gear'], excludes: true)
                ->isSatisfiedBy($game, 0, 'p0:source'),
        );
    }

    /**
     * **359.3.e.14.a — « *here* » sans référent rend `false`, et JAMAIS le compte à zéro**
     * ({@see CountMatches} `#sans-sujet`).
     *
     * C'est le seul endroit où `at_most` aurait pu répondre **vrai** par accident : zéro candidate
     * satisfait « 4 ou moins », alors que la question n'a pas été posée.
     */
    public function test_here_without_a_subject_is_false_even_for_at_most(): void
    {
        $game = $this->boardWithABattlefield();
        $predicate = $this->matcher(CountComparison::AtMost, 4, ['unit'], here: true);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'aucun sujet');
        self::assertFalse($predicate->isSatisfiedBy($game, 0, 'p0:nowhere'), 'un sujet hors du Board');

        $game->battlefieldAt(0)->units->add($this->object('p0:source', 0, self::UNIT, ZoneId::Battlefield));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, 'p0:source'));
    }

    /**
     * **Une EXISTENCE est un compte `≥ 1`**, et les deux le prouvent en partageant leur balayage
     * ({@see BoardPopulation} `#jamais-deux-balayages`).
     *
     * Le test compare les deux prédicats sur le même plateau plutôt que de le promettre : ce qui
     * doit rester vrai est que `UnitExists` et `CountMatches(AtLeast, 1)` ne divergent jamais.
     */
    public function test_an_existence_is_a_count_of_at_least_one(): void
    {
        $game = $this->board();
        $requirement = new TargetRequirement(['unit'], TargetController::Friendly);
        $exists = new UnitExists($requirement, $this->printed());
        $atLeastOne = new CountMatches(
            $requirement,
            CountComparison::AtLeast,
            1,
            false,
            new BoardPopulation($this->printed()),
        );

        self::assertFalse($exists->isSatisfiedBy($game, 0, null));
        self::assertFalse($atLeastOne->isSatisfiedBy($game, 0, null));

        $game->player(0)->base->add($this->object('p0:u1', 0));

        self::assertTrue($exists->isSatisfiedBy($game, 0, null));
        self::assertTrue($atLeastOne->isSatisfiedBy($game, 0, null));
    }

    /**
     * Le libellé dit la comparaison ET le nombre : « au moins 2 » et « exactement 2 » ne décrivent
     * pas le même plateau, donc un journal qui n'en garderait qu'un ne se relirait pas.
     */
    public function test_it_names_the_comparison_and_the_number(): void
    {
        self::assertSame('count:at_least:2', $this->matcher(CountComparison::AtLeast, 2, ['gear'])->label());
        self::assertSame('count:exactly:1', $this->matcher(CountComparison::Exactly, 1, ['unit'])->label());
        self::assertSame('count:at_most:4', $this->matcher(CountComparison::AtMost, 4, ['rune'])->label());

        // 355.9 — compter n'est pas une action du jeu, donc la règle citée est la CONTRAINTE
        // (`CountComparison` `#pas-une-regle`).
        self::assertSame('355.9', $this->matcher(CountComparison::AtLeast, 2, ['gear'])->rule());
    }

    /**
     * @param non-empty-list<string> $types
     */
    private function matcher(
        CountComparison $comparison,
        int $quantity,
        array $types,
        bool $excludes = false,
        bool $here = false,
    ): CountMatches {
        return new CountMatches(
            new TargetRequirement($types, TargetController::Friendly, atSourceLocation: $here),
            $comparison,
            $quantity,
            $excludes,
            new BoardPopulation($this->printed()),
        );
    }

    private function printed(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(typesByCardId: [
            self::UNIT => ['unit'],
            self::GEAR => ['gear'],
            'a-rune' => ['rune'],
        ]);
    }

    private function object(
        string $instanceId,
        int $controller,
        string $cardId = self::UNIT,
        ZoneId $zone = ZoneId::Base,
    ): CardInstance {
        return new CardInstance($instanceId, $cardId, $controller, $controller, $zone);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-count', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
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
