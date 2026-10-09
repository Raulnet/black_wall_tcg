<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Turn;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\ExpireTurn;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Step;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnPosition;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * The structure of a turn, rules 314-317, walked one Outstanding Task at a time.
 *
 * Every test names the rule it holds up rather than the behaviour it observes, for the reason
 * `PerformMulliganTest` gives: a hand that grew by one and a Rune Deck that shrank by two are
 * only *right* because 315.4.b asks for a draw and 315.3.b asks for two runes. The arithmetic on
 * its own would be just as happy with the wrong phase doing it.
 */
final class RiftboundTurnEngineTest extends TestCase
{
    /**
     * Rule 305 ferme la Main Phase, et avec elle la possibilité de reprendre une rune.
     *
     * La borne est celle que le règlement fournit : la 317.2.d vide le Rune Pool à l'Expiration
     * Step, donc le Power qu'un Recycle a produit n'existe plus après, et il n'y aurait plus rien
     * à rendre. Voir `Boardgame::$floatingRunes` — le mot « flottante » n'est pas du règlement.
     */
    public function testPassingTheMainPhaseEndsWhatCanBeTakenBack(): void
    {
        $game = $this->mainPhase($this->board());
        $game->markRuneFloating($game->turnPlayerIndex(), 'i-rune-0-0');

        $this->engine()->pass($game, $game->turnPlayerIndex());

        self::assertSame([], $game->floatingRunes(0));
        self::assertSame([], $game->floatingRunes(1));
    }

    /** Rule 118 — nothing of a turn exists until the Setup Process is finished. */
    public function test_a_board_that_still_owes_a_mulligan_has_no_task_and_awaits_nobody(): void
    {
        $game = $this->board(mulliganed: false);
        $engine = $this->engine();

        self::assertNull($engine->outstanding($game), 'rule 118');
        self::assertNull($engine->awaitedSeat($game), 'rule 117 is answered elsewhere');
    }

    /**
     * Rules 315-317 in order, and rule 317.3 at the end of them.
     *
     * The expected list is written out rather than derived, on purpose: deriving it from the same
     * `TurnPosition::sequence()` the engine walks would make the test agree with itself.
     */
    public function test_a_full_turn_walks_the_eight_positions_and_hands_over(): void
    {
        $game = $this->board();
        $engine = $this->engine();

        $walked = [];
        for ($guard = 0; $guard < 20; $guard++) {
            $task = $engine->outstanding($game);
            if ($task === null) {
                $awaited = $engine->awaitedSeat($game);
                if ($awaited === null) {
                    break;
                }
                $walked[] = RiftboundTurnEngine::PASS;
                $outcome = $engine->pass($game, $awaited);
                self::assertSame(Phase::Main, $outcome->phase, 'rule 316');

                continue;
            }

            $walked[] = $task->value;
            $outcome = $engine->perform($game, $task);
            if ($outcome->endsTurn) {
                break;
            }
        }

        self::assertSame([
            'awaken:ready',
            'beginning:effects',
            'beginning:hold',
            'channel:runes',
            'draw:card',
            'main:rune_pool',
            'pass',
            'ending:effects',
            'ending:expiration',
        ], $walked);

        self::assertSame(2, $game->turnNumber(), 'rule 317.3');
        self::assertSame(1, $game->turnPlayerIndex(), 'rule 306: the other seat takes the next turn');
        self::assertSame(Phase::Awaken, $game->currentPhase(), 'rule 315 starts over');
        self::assertNull($game->currentStep());
    }

    /** Rule 315.1.b via 416.1.c — readying what is already Ready does nothing, so nothing is reported. */
    public function test_awaken_readies_only_what_was_exhausted_and_only_for_the_turn_player(): void
    {
        $game = $this->board();
        $mine = $this->put($game->player(0), ZoneId::Base, 'i-mine', exhausted: true);
        $this->put($game->player(0), ZoneId::Base, 'i-ready', exhausted: false);
        $theirs = $this->put($game->player(1), ZoneId::Base, 'i-theirs', exhausted: true);

        $outcome = $this->engine()->perform($game, TurnTaskId::AwakenReady);

        self::assertSame(['i-mine'], $outcome->detail['readied'], 'rule 416.3.a');
        self::assertFalse($mine->isExhausted());
        self::assertTrue($theirs->isExhausted(), 'rule 416.3.a: the Turn Player, not both');
    }

    /**
     * Rule 315.3.b and 431.2.a — two runes, onto the board, readied.
     *
     * **Et c'est le garde de l'ADR 0008 depuis la task-107** : la tâche partage sa Game Action
     * `Channel` avec le handler d'effet (431.2 laisse une carte stipuler « *exhausted* »), donc ce
     * test dit que la phase ne gagne AUCUN pas — un seul `perform()` rend les deux runes.
     */
    public function test_the_channel_phase_puts_two_readied_runes_on_the_board(): void
    {
        $game = $this->board();
        $game->setPhase(Phase::Channel);
        $before = $game->player(0)->runeDeck->count();

        $outcome = $this->engine()->perform($game, TurnTaskId::ChannelRunes);

        self::assertCount(2, $outcome->detail['channeled'], 'rule 315.3.b');
        self::assertSame($before - 2, $game->player(0)->runeDeck->count());
        self::assertSame(2, $game->player(0)->base->count(), 'rule 431.1: onto the board');
        foreach ($game->player(0)->base->cards() as $rune) {
            self::assertFalse($rune->isExhausted(), 'rule 431.2.a');
        }
        self::assertSame(Phase::Draw, $game->currentPhase());
    }

    /**
     * Rule 487.7 — the seat going second channels an **extra** Rune in its first Channel Phase.
     *
     * The rule the analysis layer already modelled (`RiftboundAnalysisWindow`) and the turn engine
     * did not: a measurement and a game answering the same question differently is precisely what
     * the iso constraint forbids. Note what 487.7 does NOT say, and what 489.7/490.7/491.7 do: in
     * those Modes the player going first skips their first draw. The Duel has no such clause, so
     * both seats draw on turn 1.
     */
    public function test_the_seat_going_second_channels_an_extra_rune_once(): void
    {
        $game = $this->board();
        $engine = $this->engine();

        // Tour 1 : le premier joueur, deux runes.
        $game->setPhase(Phase::Channel);
        $first = $engine->perform($game, TurnTaskId::ChannelRunes);
        self::assertCount(2, $first->detail['channeled'], 'rule 315.3.b');
        self::assertFalse($first->detail['extra']);

        // Tour 2 : le siège qui joue second, trois.
        $game->advanceToNextTurn();
        $game->setPhase(Phase::Channel);
        $second = $engine->perform($game, TurnTaskId::ChannelRunes);
        self::assertCount(3, $second->detail['channeled'], 'rule 487.7');
        self::assertTrue($second->detail['extra']);

        // Tour 3 : le premier joueur de nouveau, et toujours deux.
        $game->advanceToNextTurn();
        $game->setPhase(Phase::Channel);
        self::assertCount(2, $engine->perform($game, TurnTaskId::ChannelRunes)->detail['channeled']);

        // Tour 4 : le second n'y a plus droit — 487.7 dit « their FIRST Channel Phase ».
        $game->advanceToNextTurn();
        $game->setPhase(Phase::Channel);
        $again = $engine->perform($game, TurnTaskId::ChannelRunes);
        self::assertCount(2, $again->detail['channeled'], 'une seule fois par partie');
        self::assertFalse($again->detail['extra']);
    }

    /** Rule 431.3 — a short Rune Deck channels as many as possible, which is not an error. */
    public function test_a_rune_deck_of_one_channels_one(): void
    {
        $game = $this->board(runes: 1);
        $game->setPhase(Phase::Channel);

        $outcome = $this->engine()->perform($game, TurnTaskId::ChannelRunes);

        self::assertCount(1, $outcome->detail['channeled'], 'rule 431.3');
        self::assertSame(0, $game->player(0)->runeDeck->count());
    }

    /** Rule 315.4.b — one card, from the top of the Main Deck. */
    public function test_the_draw_phase_draws_one(): void
    {
        $game = $this->board();
        $game->setPhase(Phase::Draw);

        $outcome = $this->engine()->perform($game, TurnTaskId::DrawCard);

        self::assertCount(1, $outcome->detail['drawn'], 'rule 315.4.b');
        self::assertSame([], $outcome->detail['burnOuts']);
        self::assertSame(1, $game->player(0)->hand->count());
    }

    /**
     * Rule 315.4.b.1 into 432.2, and 315.4.b.2 out of it: the Burn Out repairs the deck, hands a
     * point to an opponent, and the draw still happens.
     */
    public function test_an_empty_main_deck_burns_out_and_then_still_draws(): void
    {
        $game = $this->board(deck: 0);
        $game->setPhase(Phase::Draw);
        $this->put($game->player(0), ZoneId::Trash, 'i-trash-a');
        $this->put($game->player(0), ZoneId::Trash, 'i-trash-b');

        $outcome = $this->engine()->perform($game, TurnTaskId::DrawCard);

        self::assertCount(1, $outcome->detail['burnOuts'], 'rule 432.2');
        self::assertSame(2, $outcome->detail['burnOuts'][0]['recycled'], 'rule 432.2.b');
        self::assertSame(1, $outcome->detail['burnOuts'][0]['pointTo'], 'rule 432.2.c');
        self::assertSame(1, $game->player(1)->points());
        self::assertCount(1, $outcome->detail['drawn'], 'rule 315.4.b.2');
        self::assertSame(0, $game->player(0)->trash->count());
    }

    /**
     * Rule 432.3.a — an empty deck AND an empty trash repeats, "until an opponent passes the
     * Victory Score and wins the game". It is a loop by design and it must terminate.
     */
    public function test_burning_out_with_nothing_to_recycle_ends_the_game_by_points(): void
    {
        $game = $this->board(deck: 0);
        $game->setPhase(Phase::Draw);

        $this->engine()->perform($game, TurnTaskId::DrawCard);

        self::assertTrue($game->isGameOver(), 'rule 432.3.a into 474');
        self::assertSame(1, $game->winnerIndex());
        self::assertSame($game->victoryScore, $game->player(1)->points());
        self::assertSame(Phase::Draw, $game->currentPhase(), 'a finished game keeps the pointer where it ended');
    }

    /** Rules 471.2 and 473.1 — a Held Battlefield is one Point, an uncontrolled one is none. */
    public function test_the_scoring_step_holds_only_the_battlefields_the_turn_player_controls(): void
    {
        $game = $this->board();
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-mine', 'ogn-bf-001', 0, 0, ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield(new CardInstance('i-bf-open', 'ogn-bf-002', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Beginning, Step::Scoring);

        $outcome = $this->engine()->perform($game, TurnTaskId::BeginningHold);

        self::assertSame(['ogn-bf-001'], $outcome->detail['held'], 'rule 471.2');
        self::assertSame(1, $game->player(0)->points(), 'rule 473.1');
        self::assertSame(0, $game->player(1)->points());
    }

    /** Rule 317.2.d — "**each** player's Rune Pool empties", not the Turn Player's alone. */
    public function test_the_expiration_step_clears_both_seats(): void
    {
        $game = $this->board();
        $game->player(0)->setEnergy(3);
        $game->player(1)->addPower('fury', 2);
        $game->setPhase(Phase::Ending, Step::Expiration);

        $outcome = $this->engine()->perform($game, TurnTaskId::EndingExpiration);

        self::assertSame([0, 1], $outcome->detail['cleared'], 'rule 317.2.d');
        self::assertSame(0, $game->player(0)->energy());
        self::assertSame([], $game->player(1)->powerPool());
        self::assertTrue($outcome->endsTurn, 'rule 317.3');
    }

    /**
     * Le compteur de Recycles est un fait du tour, pas de la partie (décision du 2026-08-13,
     * `Boardgame::recycledRunes()`) : une fois le Power perdu (317.2.d), une rune recyclée est
     * une carte du deck comme une autre, et un compteur qui la montrerait encore promettrait
     * une reprise que la règle refuse.
     */
    public function test_the_expiration_step_clears_the_recycle_tally_of_every_seat(): void
    {
        $game = $this->board();
        $game->recordRecycledRunes(0, 'order');
        $game->recordRecycledRunes(1, 'fury', 2);
        $game->setPhase(Phase::Ending, Step::Expiration);

        $this->engine()->perform($game, TurnTaskId::EndingExpiration);

        self::assertSame([], $game->recycledRunes(0));
        self::assertSame([], $game->recycledRunes(1));
    }

    /**
     * Rules 316.2/316.3 puis 316.5.a — la Main Phase doit une tâche **avant** d'attendre quelqu'un.
     *
     * C'est la seule position du tour où les deux se suivent, et elle est donc la seule que
     * `TurnPosition` seule ne sait pas décrire : « il reste une tâche » et « on attend le joueur »
     * y sont le même endroit et deux moments (`TurnTaskId::at()`).
     */
    public function test_the_main_phase_empties_the_rune_pools_before_it_waits_on_anyone(): void
    {
        $game = $this->board();
        $game->setPhase(Phase::Main);
        $game->player(0)->setEnergy(3);
        $game->player(1)->addPower('fury', 2);
        $engine = $this->engine();

        self::assertSame(TurnTaskId::MainRunePool, $engine->outstanding($game), 'rule 316.3');
        self::assertNull($engine->awaitedSeat($game), 'une tâche imposée n’attend personne');

        $outcome = $engine->perform($game, TurnTaskId::MainRunePool);

        self::assertSame('316.3', $outcome->rule);
        self::assertSame(Phase::Main, $game->currentPhase(), 'la tâche ouvre la phase, elle ne la quitte pas');
        self::assertSame(0, $game->player(0)->energy(), 'rule 167.1');
        self::assertSame([], $game->player(1)->powerPool(), 'rule 167.1');
        self::assertSame(
            [0 => ['energy' => 3, 'power' => []], 1 => ['energy' => 0, 'power' => ['fury' => 2]]],
            $outcome->detail['emptied'],
            'ce qui a été perdu, puisque 166.3 dit qu’aucun marqueur ne le porte',
        );

        self::assertNull($engine->outstanding($game), 'rule 316.5: plus de tâche, la phase est ouverte');
        self::assertSame(0, $engine->awaitedSeat($game), 'rule 316.5.b');

        $outcome = $engine->pass($game, 0);

        self::assertSame(RiftboundTurnEngine::PASS, $outcome->actionId);
        self::assertSame('305', $outcome->rule);
        self::assertSame(Phase::Ending, $game->currentPhase());
        self::assertSame(Step::Ending, $game->currentStep());
    }

    /**
     * **316.3 becomes observable for the first time with a REAL credit (task-51, tranche 1)**,
     * where the test above only ever set a pool value by hand.
     *
     * `.agent/moteur.md` names the condition exactly: this rule's effect "*reste invisible tant
     * que rien ne peut ajouter de ressources entre la 317.2.d et elle*", and the day it stops
     * being invisible is "*la première capacité activable **hors** de la Main Phase*" — the
     * generalised `[Add]` of an activated ability with `[Reaction]` (430.2, 813.1.b), resolving
     * during a Chain that is open on someone else's turn rather than during its owner's own Main
     * Phase.
     *
     * This test doesn't reopen a whole activation to get there — `PlayCardTest` and
     * `RiftboundActivateAction` already hold that path end to end. It goes straight to what 430.2
     * makes those abilities resolve THROUGH — `AddAbilities::add()`, the one writer 430.1 has —
     * called on a board sitting in `Phase::Beginning`, standing in for any moment a Reaction
     * window can open before this seat's own Main Phase does. The resource is real, it floats
     * past that phase, and it is 316.3 — not this test — that makes it disappear the next time
     * seat 1 opens a Main Phase.
     */
    public function test_a_resource_added_outside_the_main_phase_floats_until_it_is_wiped(): void
    {
        $game = $this->board();
        $game->setPhase(Phase::Beginning);
        $cleanup = new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer()));

        // 430.2 — a genuine credit, not a hand-set pool value, landing while seat 1 is not even
        // the active player's own Main Phase.
        (new AddAbilities($cleanup))->add($game, 1, new AddAbility(AddAbility::POWER, 'chaos', 1));

        self::assertSame(['chaos' => 1], $game->player(1)->powerPool(), '430.1 — the credit really happened');

        // The turn moves on without anyone touching that Power — nothing in this engine reads or
        // clears a Rune Pool outside the 316.3 task itself.
        $game->setPhase(Phase::Main);
        $engine = $this->engine();

        self::assertSame(TurnTaskId::MainRunePool, $engine->outstanding($game), 'rule 316.3');

        $outcome = $engine->perform($game, TurnTaskId::MainRunePool);

        self::assertSame('316.3', $outcome->rule);
        self::assertSame([], $game->player(1)->powerPool(), 'rule 167.1 — the floated credit is gone');
        self::assertSame(
            ['energy' => 0, 'power' => ['chaos' => 1]],
            $outcome->detail['emptied'][1],
            'ce que 316.3 a perdu est bien ce que 430.2 avait réellement ajouté',
        );
    }

    /**
     * Rule 316.5.b — an opponent may not end someone else's phase.
     *
     * **It asserts the code and not the sentence**, and the difference is not cosmetic: the
     * message names the two seats, so it changes whenever the board does, and a test hanging off
     * it fails for reasons that have nothing to do with 316.5.b. `RefusalCode` is what a refusal
     * promises to keep — see its docblock for why a rule number cannot play that part.
     */
    public function test_the_opponent_cannot_pass_the_turn_players_main_phase(): void
    {
        $game = $this->mainPhase($this->board());

        $refusal = $this->refusalOf(fn () => $this->engine()->pass($game, 1));

        self::assertSame(RefusalCode::NotYourSeat->value, $refusal->refusalCode);
        self::assertSame('316.5.b', $refusal->rule);
    }

    /**
     * **The change the roadmap announced: `awaitedSeat()` reads the Chain before the turn.**
     *
     * 316.5.b and 312.2.a agree in a Neutral Open state, which is why this method could return the
     * Turn Player and be right by coincidence. A Chain ends the coincidence — 309.1 puts the turn
     * in a Closed State, where the Turn Player has no particular say and the seat that matters is
     * the one holding Priority (312.2.c/d).
     */
    public function test_a_chain_makes_the_awaited_seat_the_one_with_priority(): void
    {
        $game = $this->mainPhase($this->board());
        $engine = $this->engine();
        self::assertSame(0, $engine->awaitedSeat($game), 'rule 316.5.b, avant toute Chain');

        $item = new ChainItem('i-spell', 0, ChainItemKind::Spell);
        // 337.4 — Priority ne se déplace qu'une fois qu'il ne reste rien à finaliser ; un item
        // Pending fait attendre son contrôleur par DEVOIR et non par droit (337.1).
        $item->finalize();
        $game->pushChainItem($item);
        $game->grantPriorityTo(1);

        self::assertSame(1, $engine->awaitedSeat($game), 'rules 309.1 / 312.2.d');
        self::assertNull($engine->outstanding($game), 'la Chain n’est pas une tâche du tour');
    }

    /**
     * **383.3 — une capacité déclenchée en attente n'attend personne** (`awaitedSeat()` `#capacite`).
     *
     * C'est la seule exception à la 337.1, et elle vient de ce que la règle demande vraiment : son
     * contrôleur doit « *complete the steps of playing it* », et une capacité posée par la 383.3
     * n'en a aucune — ni coût, ni choix. Rendre son contrôleur ferait attendre la partie sur une
     * question que personne ne lui a posée, indéfiniment, sans qu'une ligne ne plante.
     *
     * Le contraste tient dans la même méthode : le même item, sans son rang de capacité, **est**
     * une carte, et sa Pending-ité est bien un devoir (445).
     */
    public function test_a_pending_triggered_ability_awaits_the_engine_and_not_its_controller(): void
    {
        $game = $this->mainPhase($this->board());
        $engine = $this->engine();

        $game->pushChainItem(new ChainItem('i-drake', 1, ChainItemKind::Ability, sourceAbilityIndex: 0));

        self::assertNull($engine->awaitedSeat($game), 'rule 383.3 : rien à demander à son contrôleur');
        self::assertNull($engine->outstanding($game), 'rule 336 : une Chain existe');

        $card = $this->mainPhase($this->board());
        $card->pushChainItem(new ChainItem('i-unit', 1, ChainItemKind::Permanent));

        self::assertSame(1, $engine->awaitedSeat($card), 'rules 337.1 / 445 : une carte, elle, doit être payée');
    }

    /** 339.1 — tous ont passé : la Chain n'attend plus un siège mais le moteur, qui doit résoudre. */
    public function test_a_chain_nobody_holds_priority_on_awaits_the_engine(): void
    {
        $game = $this->mainPhase($this->board());
        $item = new ChainItem('i-spell', 0, ChainItemKind::Spell);
        $item->finalize();
        $game->pushChainItem($item);
        $game->grantPriorityTo(null);

        self::assertNull($this->engine()->awaitedSeat($game), 'rules 339.1 / 340');
    }

    /**
     * Rule 305 — « *when there are no items on the Chain* » : la première moitié de la règle, qui
     * n'avait rien à garder tant qu'aucune Chain n'existait.
     *
     * Le siège prioritaire est ici le Turn Player, donc le refus ne peut pas venir de la 316.5.b :
     * ce que ce test isole, c'est qu'on ne ferme pas une phase par-dessus une fenêtre ouverte.
     */
    public function test_a_phase_cannot_end_while_a_chain_exists(): void
    {
        $game = $this->board();
        $game->setPhase(Phase::Main);
        $game->pushChainItem(new ChainItem('i-spell', 0, ChainItemKind::Spell));
        $game->grantPriorityTo(0);

        $refusal = $this->refusalOf(fn () => $this->engine()->pass($game, 0));

        self::assertSame(RefusalCode::ChainNotEmpty->value, $refusal->refusalCode);
        self::assertSame('305', $refusal->rule);
        self::assertSame(Phase::Main, $game->currentPhase(), 'la phase n’a pas bougé');
    }

    /** Rule 303 — the phases of a turn are rigid, so a stale caller is refused rather than obeyed. */
    public function test_performing_a_task_the_turn_is_not_at_is_refused(): void
    {
        $game = $this->board();

        $refusal = $this->refusalOf(fn () => $this->engine()->perform($game, TurnTaskId::DrawCard));

        self::assertSame(RefusalCode::WrongTurnPosition->value, $refusal->refusalCode);
        self::assertSame('303', $refusal->rule);
    }

    /** Rule 305 — nothing is waiting on a player outside a Main Phase, so there is nothing to pass. */
    public function test_passing_outside_a_main_phase_is_refused(): void
    {
        $refusal = $this->refusalOf(fn () => $this->engine()->pass($this->board(), 0));

        self::assertSame(RefusalCode::NobodyIsAwaited->value, $refusal->refusalCode);
        self::assertSame('305', $refusal->rule);
    }

    /**
     * Le refus lui-même, pour pouvoir le lire plutôt que seulement le constater.
     *
     * `expectException()` dit qu'un refus a eu lieu et ne dit pas lequel ; c'est le contraire de
     * ce qu'on veut vérifier ici.
     */
    private function refusalOf(callable $act): TurnRuleViolationException
    {
        try {
            $act();
        } catch (TurnRuleViolationException $refusal) {
            return $refusal;
        }

        self::fail('la règle aurait dû refuser');
    }

    /**
     * The eight positions, and the fact that exactly one of them has no task.
     *
     * It guards the derivation `TurnPosition::sequence()` performs: the day a Phase gains a Step
     * or a `Cleanup` case appears in `Phase`, this is what says the turn changed shape.
     */
    public function test_a_turn_has_eight_positions_and_only_the_main_phase_waits(): void
    {
        $sequence = TurnPosition::sequence();

        self::assertCount(8, $sequence);

        // 316.2/316.3 — la Main Phase porte elle aussi une tâche, et c'est la seule dont
        // l'exécution ne fait pas avancer le tour : elle ouvre la phase où elle se trouve.
        $staying = array_values(array_filter(
            $sequence,
            static fn (TurnPosition $position): bool => $position->task()?->advancesPosition() === false,
        ));

        self::assertCount(1, $staying);
        self::assertSame(Phase::Main, $staying[0]->phase, 'rule 316.5.a');
        self::assertSame([], array_filter(
            $sequence,
            static fn (TurnPosition $position): bool => $position->task() === null,
        ), 'toute position du tour porte désormais une tâche');
    }

    private function engine(): RiftboundTurnEngine
    {
        $cleanup = new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer()));

        return new RiftboundTurnEngine(
            new ReadyAll(new Ready(new PermissionRestrictions(new DeclaredCharacteristics()))),
            new ScoreHolds(),
            new Channel(),
            new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
            new ExpireTurn($cleanup),
            $cleanup,
        );
    }

    /**
     * A board past rule 117 with nothing on it — no Battlefields, no cards in play — which is what
     * every one of these tests wants: the turn structure, without a game state distracting from it.
     */
    private function board(bool $mulliganed = true, int $deck = 10, int $runes = 12): Boardgame
    {
        $game = Boardgame::newDuel('m-turn', 'Alice', 'Bo', rngSeed: 4242, firstPlayerIndex: 0);

        foreach ($game->players() as $player) {
            for ($i = 0; $i < $deck; $i++) {
                $this->put($player, ZoneId::MainDeck, "i-deck-{$player->index}-{$i}");
            }
            for ($i = 0; $i < $runes; $i++) {
                $this->put($player, ZoneId::RuneDeck, "i-rune-{$player->index}-{$i}");
            }
            if ($mulliganed) {
                $game->markMulliganed($player->index);
            }
        }

        return $game;
    }

    /**
     * Le même plateau, à sa Main Phase **ouverte** : la 316.3 faite, donc la 316.5.a en vigueur.
     *
     * Il existe parce que la plupart de ces tests parlent de ce qu'un joueur peut faire dans sa
     * Main Phase, et qu'y arriver demande désormais une tâche de plus.
     */
    private function mainPhase(Boardgame $game): Boardgame
    {
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        return $game;
    }

    private function put(Player $player, ZoneId $zone, string $instanceId, bool $exhausted = false): CardInstance
    {
        $card = new CardInstance($instanceId, 'ogn-001-00' . ($player->index + 1), $player->index, $player->index, $zone, $exhausted);

        match ($zone) {
            ZoneId::MainDeck => $player->mainDeck->add($card),
            ZoneId::RuneDeck => $player->runeDeck->add($card),
            ZoneId::Base => $player->base->add($card),
            ZoneId::Trash => $player->trash->add($card),
            default => throw new \InvalidArgumentException("This helper does not fill {$zone->value}."),
        };

        return $card;
    }
}
