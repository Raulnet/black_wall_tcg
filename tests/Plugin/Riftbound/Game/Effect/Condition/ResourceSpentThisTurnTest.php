<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\Condition\ResourceSpentThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use PHPUnit\Framework\TestCase;

/**
 * **444.1 / 356.7 — « *If you've spent [4] or more to play a spell this turn* »** (`Prepared
 * Neophyte`, unl-004-219, task-131).
 *
 * Chaque test isole **un mot** de la phrase, la discipline d'`UnitIsAloneTest` : « *spent* »
 * (l'Energy réellement retirée), « *a spell* » (419.4.a — seul son cri porte la charge utile),
 * « *this turn* » (le registre se vide au changement de tour) et « *you* » (740.1.a).
 *
 * <a id="une-somme-et-pas-un-maximum"></a>
 * ## Ce que le premier test tient et qu'aucun autre ne verrait
 *
 * Deux sorts payés 3 et 1 valent 4 : c'est une **SOMME**, jamais le plus cher. Une lecture qui
 * aurait gardé le maximum passerait tous les autres tests de ce fichier.
 */
final class ResourceSpentThisTurnTest extends TestCase
{
    /** `#une-somme-et-pas-un-maximum` — deux sorts, aucun des deux ne suffit seul. */
    public function test_two_spells_are_summed_and_not_maximised(): void
    {
        $game = $this->board();
        $this->spell($game, seat: 0, energy: 3);

        self::assertFalse($this->atLeastFour()->isSatisfiedBy($game, 0, null));

        $this->spell($game, seat: 0, energy: 1);

        self::assertTrue($this->atLeastFour()->isSatisfiedBy($game, 0, null));
    }

    /**
     * **419.4.a — le cri d'un PERMANENT part à la POSE**, avant que l'étape 4 n'ait payé quoi que
     * ce soit, donc il ne porte aucune charge utile et n'entre dans aucune somme.
     *
     * C'est ce qui rend « *to play a **spell*** » vrai sans que ce prédicat lise le type d'une
     * carte, et c'est verrouillé ici plutôt que supposé : une unité jouée pour 5 ne compte pas.
     */
    public function test_a_permanent_played_for_five_does_not_count(): void
    {
        $game = $this->board();
        $game->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:a-unit'));

        self::assertFalse($this->atLeastFour()->isSatisfiedBy($game, 0, null));
    }

    /**
     * **355.8 / 809.1.c — le cri `chosen` redit le MÊME nombre une fois par cible**
     * ({@see \App\Plugin\Riftbound\Game\Chain\ChainProcess} `#le-choix-est-un-fait`), donc sommer
     * le registre sans filtrer sur `card_played` ferait payer trois fois un sort à trois cibles.
     */
    public function test_a_chosen_target_never_adds_to_the_sum(): void
    {
        $game = $this->board();
        $facts = EventFacts::none()->with(EventFact::EnergySpent, 4);
        $game->emit(new EmittedEvent(GameEvent::Chosen, 0, 'p0:a-target', facts: $facts));
        $game->emit(new EmittedEvent(GameEvent::Chosen, 0, 'p0:b-target', facts: $facts));

        self::assertFalse($this->atLeastFour()->isSatisfiedBy($game, 0, null));
    }

    /** **383.1.b / 1.35** — « *this turn* » : le registre se vide avec le tour. */
    public function test_the_sum_falls_back_to_zero_on_the_next_turn(): void
    {
        $game = $this->board();
        $this->spell($game, seat: 0, energy: 5);

        self::assertTrue($this->atLeastFour()->isSatisfiedBy($game, 0, null));

        $game->advanceToNextTurn();

        self::assertFalse($this->atLeastFour()->isSatisfiedBy($game, 0, null));
    }

    /** **740.1.a** — « *YOU've spent* » : le sort de l'adversaire ne renforce personne ici. */
    public function test_the_other_seat_spending_does_not_count(): void
    {
        $game = $this->board();
        $this->spell($game, seat: 1, energy: 6);

        self::assertFalse($this->atLeastFour()->isSatisfiedBy($game, 0, null));
        self::assertTrue($this->atLeastFour()->isSatisfiedBy($game, 1, null));
    }

    /**
     * **La comparaison est celle que la carte IMPRIME** — le prédicat ne la choisit pas, il
     * l'applique, la stance de {@see \App\Plugin\Riftbound\Game\Effect\Condition\EventFactIs}.
     */
    public function test_the_comparison_is_the_one_the_card_prints(): void
    {
        $game = $this->board();
        $this->spell($game, seat: 0, energy: 4);

        self::assertTrue(
            (new ResourceSpentThisTurn(StatComparison::Equals, 4))->isSatisfiedBy($game, 0, null),
        );
        self::assertFalse(
            (new ResourceSpentThisTurn(StatComparison::GreaterThan, 4))->isSatisfiedBy($game, 0, null),
        );
    }

    /** 444.1 — le numéro de règle cité par la couverture et par le journal. */
    public function test_it_cites_the_rule_that_defines_paying(): void
    {
        self::assertSame('444.1', $this->atLeastFour()->rule());
        self::assertSame('energy_spent_this_turn', $this->atLeastFour()->label());
    }

    private function atLeastFour(): ResourceSpentThisTurn
    {
        return new ResourceSpentThisTurn(StatComparison::GreaterThanOrEqual, 4);
    }

    /** 419.4.a — le cri d'un sort, avec l'Energy que l'étape 4 a retirée du pool. */
    private function spell(Boardgame $game, int $seat, int $energy): void
    {
        $game->emit(new EmittedEvent(
            GameEvent::CardPlayed,
            $seat,
            sprintf('p%d:spell-%d', $seat, $energy),
            facts: EventFacts::none()->with(EventFact::EnergySpent, $energy),
        ));
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-spent', 'Alice', 'Bo', rngSeed: 131, firstPlayerIndex: 0);
    }
}
