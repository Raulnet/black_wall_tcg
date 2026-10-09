<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\PriorityAndFocus;
use App\Plugin\Riftbound\Game\TurnState;
use PHPUnit\Framework\TestCase;

/**
 * **Les quatre lois de la règle 311**, une par test, plus ce que Priority vaut sur un plateau.
 *
 * La 311 est un titre (« Priority and Focus ») : les quatre lois qu'elle recouvre sont numérotées
 * 313.2 à 313.5, et chacune est testée contre l'objet qui la tient — trois dans les mutateurs de
 * `PriorityAndFocus`, la quatrième sur `Boardgame`, seul à savoir dans quel état est le tour.
 *
 * **Ce que ces tests n'ont pas le droit de prouver** : que le Focus fonctionne en partie. Il n'a
 * aucun producteur (313.5 le réserve au Showdown State, task-06), et c'est précisément la loi 4
 * qui l'établit ici. Les lois 1 à 3 décrivent donc un droit que rien n'accorde encore — écrites
 * maintenant pour que le Showdown les trouve tenues, et pas pour prétendre qu'il existe.
 */
final class PriorityAndFocusTest extends TestCase
{
    /** **Loi 1** — 313.2 : « *a player who gains Focus also gains Priority*. » */
    public function test_gaining_focus_grants_priority_too(): void
    {
        $rights = new PriorityAndFocus();

        $rights->gainFocus(1);

        self::assertSame(1, $rights->focusIndex(), 'rule 313.2');
        self::assertSame(1, $rights->priorityIndex(), 'rule 313.2 / 312.2.b — sans qu’un appelant l’accorde');
    }

    /**
     * **Loi 2** — 313.3 : « *a player who passes Priority retains Focus*. »
     *
     * C'est la loi qui justifie deux champs plutôt qu'un : après ce passage, un joueur a le Focus
     * pendant que son adversaire a Priority, et aucun champ unique ne saurait le dire.
     */
    public function test_passing_priority_does_not_lose_focus(): void
    {
        $rights = new PriorityAndFocus();
        $rights->gainFocus(0);

        $rights->grantPriorityTo(1);

        self::assertSame(1, $rights->priorityIndex());
        self::assertSame(0, $rights->focusIndex(), 'rule 313.3');
    }

    /**
     * **Loi 3** — 313.4 : « *a player may not make discretionary actions with Focus unless they
     * also possess Priority*. »
     */
    public function test_focus_without_priority_authorises_nothing(): void
    {
        $rights = new PriorityAndFocus();
        $rights->gainFocus(0);
        $rights->grantPriorityTo(1);

        self::assertFalse($rights->mayTakeDiscretionaryActions(0), 'rule 313.4 — le Focus seul ne permet rien');
        self::assertTrue($rights->mayTakeDiscretionaryActions(1), 'rule 312.1.a');
    }

    /** 312.1.b — personne n'a Priority : personne ne peut agir, y compris celui qui a le Focus. */
    public function test_nobody_acts_when_nobody_holds_priority(): void
    {
        $rights = new PriorityAndFocus();
        $rights->gainFocus(0);
        $rights->grantPriorityTo(null);

        self::assertFalse($rights->mayTakeDiscretionaryActions(0), 'rule 312.1.b');
        self::assertFalse($rights->mayTakeDiscretionaryActions(1));
    }

    /**
     * **Loi 4** — 313.5 : « *if the turn is in a Neutral State, no player has Focus*. »
     *
     * Tenue deux fois parce que l'information vit sur le plateau : en écriture on refuse
     * d'accorder un Focus qu'aucun état ne permet, en lecture on n'en rendrait aucun de toute
     * façon.
     *
     * **Le Focus a un producteur depuis la task-06** (un Showdown ouvert, 345/466.2.c.1.a), donc cette
     * loi cesse d'être vraie par vacuité et devient une vraie garde : elle sépare deux états que le
     * moteur atteint tous les deux. C'est l'état par défaut d'un tour qui est éprouvé ici — hors
     * Showdown, personne n'a le Focus et en accorder un est refusé.
     */
    public function test_nobody_has_focus_in_a_neutral_state(): void
    {
        $game = $this->game();
        self::assertTrue($game->turnState()->isNeutral(), 'rule 308.2 — aucun Showdown en cours');

        self::assertNull($game->focusIndex(), 'rule 313.5');

        $this->expectException(\LogicException::class);
        $game->grantFocus(0);
    }

    /**
     * **Le corollaire a changé de sens avec la task-06** : les quatre états de la 310 sont
     * atteignables, donc le Focus a bel et bien un producteur.
     *
     * L'assertion garde sa raison d'être, retournée : elle disait « aucun état Showdown n'est
     * atteignable, donc la loi 4 est vraie par vacuité » ; elle dit maintenant que les deux
     * familles coexistent, ce qui est ce qui rend la loi 4 **testable** plutôt que vide.
     */
    public function test_both_families_of_state_are_now_reachable(): void
    {
        $reachable = TurnState::producers();

        self::assertSame(TurnState::cases(), $reachable, 'les quatre états de la 310 ont un producteur');
        self::assertNotEmpty(array_filter($reachable, static fn (TurnState $s): bool => $s->isNeutral()));
        self::assertNotEmpty(array_filter($reachable, static fn (TurnState $s): bool => !$s->isNeutral()));
    }

    /**
     * 312.2.a — « *when the turn is in a Neutral Open State during their Main Phase* ».
     *
     * Dérivé et non accordé : c'est la position qui donne Priority au Turn Player, donc un plateau
     * relu d'un snapshot répond juste sans que personne ait eu à l'y écrire.
     */
    public function test_the_turn_player_holds_priority_in_a_neutral_open_main_phase(): void
    {
        $game = $this->game();
        $game->setPhase(Phase::Main);

        self::assertSame($game->turnPlayerIndex(), $game->priorityIndex(), 'rule 312.2.a');
        self::assertTrue($game->mayTakeDiscretionaryActions($game->turnPlayerIndex()));
        self::assertFalse($game->mayTakeDiscretionaryActions(1 - $game->turnPlayerIndex()), 'rule 316.5.b');
    }

    /** Hors Main Phase, la 312.2.a ne s'applique pas : personne ne prend de Discretionary Action. */
    public function test_nobody_holds_priority_outside_the_main_phase(): void
    {
        $game = $this->game();
        $game->setPhase(Phase::Channel);

        self::assertNull($game->priorityIndex(), 'rule 312.2.a ne parle que de la Main Phase');
    }

    /**
     * La 312.2.a s'arrête là où la Chain commence.
     *
     * En Closed State, Priority est **celle qu'on a accordée** (312.2.c/d) et non plus celle que
     * la phase donne : le Turn Player peut parfaitement ne pas l'avoir.
     */
    public function test_a_chain_takes_priority_away_from_the_position(): void
    {
        $game = $this->game();
        $game->setPhase(Phase::Main);
        $game->pushChainItem(new ChainItem('i-spell', 0, ChainItemKind::Spell));

        self::assertNull($game->priorityIndex(), 'un item Pending : personne n’a Priority (337.1.a)');

        $game->grantPriorityTo(1);

        self::assertSame(1, $game->priorityIndex(), 'rule 312.2.c');
        self::assertFalse($game->mayTakeDiscretionaryActions(0), 'le Turn Player ne l’a plus');
    }

    /** Un siège qui n'existe pas ne reçoit pas Priority — la même validation que tout index de siège. */
    public function test_priority_cannot_be_granted_to_a_seat_that_does_not_exist(): void
    {
        $this->expectException(\OutOfRangeException::class);

        $this->game()->grantPriorityTo(7);
    }

    private function game(): Boardgame
    {
        return Boardgame::newDuel('m-311', 'Alice', 'Bo', rngSeed: 311);
    }
}
