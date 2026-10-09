<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\Condition\PhaseIs;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Les deux prédicats de la task-116** : l'ÉTAT d'un objet (442.2, 323.2) et la PHASE (304, 315).
 *
 * Ils entrent ensemble parce qu'ils répondent à la même question sous deux sujets — « qu'est-ce
 * qui choisit entre les deux nombres d'un « *… instead* » ? » — et qu'aucun des deux ne fait rien
 * au plateau ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate}
 * `#pourquoi-une-interface`).
 */
final class SubjectAndPhasePredicatesTest extends TestCase
{
    /**
     * **442.2 / 323.2 — le prédicat lit l'état du SUJET qu'on lui passe**, quel que soit lequel :
     * c'est ce qui permet à une seule classe de servir « *this* » et « *it* »
     * ({@see SubjectHasState} `#un-predicat-deux-sujets`).
     */
    public function test_it_reads_the_state_of_whatever_subject_it_is_handed(): void
    {
        $game = $this->board();
        $unit = $this->unit($game);

        $empowered = new SubjectHasState(TargetState::Empowered);
        self::assertFalse($empowered->isSatisfiedBy($game, 0, $unit->instanceId));

        $unit->empower();
        self::assertTrue($empowered->isSatisfiedBy($game, 0, $unit->instanceId));

        $attacker = new SubjectHasState(TargetState::Attacker);
        self::assertFalse($attacker->isSatisfiedBy($game, 0, $unit->instanceId), '323.2 — aucune désignation');

        $unit->addStatusMarker(Showdown::ATTACKER);
        self::assertTrue($attacker->isSatisfiedBy($game, 0, $unit->instanceId));
    }

    /**
     * **359.3.e.14.a — un sujet absent ou introuvable répond `false`**, jamais `true` et jamais une
     * exception ({@see SubjectHasState} `#un-sujet-absent-repond-non`).
     */
    public function test_a_missing_subject_answers_no(): void
    {
        $game = $this->board();
        $predicate = new SubjectHasState(TargetState::Empowered);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'aucune liaison');
        self::assertFalse($predicate->isSatisfiedBy($game, 0, 'parti-du-plateau'), 'une instance introuvable');
    }

    /** Le libellé et la règle sont ceux de l'ÉTAT, parce que c'est lui qui décide. */
    public function test_it_is_named_by_the_state_it_reads(): void
    {
        $predicate = new SubjectHasState(TargetState::Attacker);

        self::assertSame('is_attacker', $predicate->label());
        self::assertSame('464.2.c.3', $predicate->rule());
    }

    /**
     * **304 — « *your* Beginning Phase » est DEUX questions**, et le prédicat les pose toutes les
     * deux ({@see PhaseIs} `#deux-questions-un-predicat`).
     *
     * Le siège interrogé est le contrôleur de ce qui résout (740.1.a), donc l'adversaire du Turn
     * Player reçoit `false` dans la même phase — ce qui est exactement ce que le possessif dit, et
     * ce qu'une lecture de la seule phase aurait manqué une fois sur deux.
     */
    public function test_a_phase_is_the_turn_players_phase_and_nobody_elses(): void
    {
        $game = $this->board();
        $turnPlayer = $game->turnPlayerIndex();
        $predicate = new PhaseIs(Phase::Beginning);

        self::assertFalse($predicate->isSatisfiedBy($game, $turnPlayer, null), '314 — le tour s’ouvre sur l’Awaken');

        $game->setPhase(Phase::Beginning);
        self::assertTrue($predicate->isSatisfiedBy($game, $turnPlayer, null));
        self::assertFalse(
            $predicate->isSatisfiedBy($game, 1 - $turnPlayer, null),
            '304 — ce n’est pas SA Beginning Phase',
        );
    }

    /** Une autre phase répond `false` au Turn Player lui-même. */
    public function test_another_phase_answers_no(): void
    {
        $game = $this->board();
        $game->setPhase(Phase::Beginning);

        self::assertFalse((new PhaseIs(Phase::Ending))->isSatisfiedBy($game, $game->turnPlayerIndex(), null));
        self::assertSame('phase:beginning', (new PhaseIs(Phase::Beginning))->label());
        self::assertSame('304', (new PhaseIs(Phase::Beginning))->rule());
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-116', 'Alice', 'Bo', rngSeed: 11);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }

    private function unit(Boardgame $game): CardInstance
    {
        $card = new CardInstance('p0:unit:0', 'ogn-175-298', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($card);

        return $card;
    }
}
