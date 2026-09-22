<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **383.3.d — un lot qui attend son ORDRE n'est pas un pas du moteur**, et la partie gèle si les
 * deux se disputent le sol.
 *
 * <a id="le-gel-de-la-70"></a>
 * ## Le défaut, qui est ANTÉRIEUR à la task-70 et n'avait aucun occupant
 *
 * `RiftboundAdvanceSession::advance()` pose la question du **moteur** avant celle du **siège** :
 * `engineStepIsOutstanding()` d'abord, `awaitedSeat()` ensuite. Or seule la seconde lisait le lot
 * (`RiftboundTurnEngine` `#ordre-des-declenchements`), donc un lot en attente doublé d'une tâche de
 * tour (315-317) faisait gagner la tâche — et `RiftboundTriggerDetector::detect()` **LÈVE** quand un
 * lot pend, parce que drainer la file d'événements par-dessus écraserait des déclenchements que
 * rien ne pourrait reconstruire (`Boardgame` `#transitoire`).
 *
 * **Rien ne l'atteignait, et la task-70 n'a fait que l'ATTEINDRE** — mesuré, pas supposé : les 55
 * lots réellement produits sont tous des `card_played` (plus deux `held`), donc **aucun** ne vient
 * des cinq « *when I attack, stun an enemy unit here* » que cette task fait compiler. Ce qu'elle
 * déplace est la **liste jouable** (sept cartes entrent, six sortent), donc la suite des coups
 * change et un lot finit par coïncider avec une tâche de tour Outstanding. Les deux mêmes
 * appariements gèlent **zéro** fois sur le code d'avant (30 graines chacun) et la partie gelait
 * après, à la première coïncidence — graine 25, `Vex Champion Deck` contre lui-même.
 *
 * **C'est le gel de `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel`**, dans sa forme bruyante : une
 * `LogicException` plutôt qu'un `awaiting: none` silencieux. Le test tient les deux bords — le
 * moteur se tait, et le siège est bien celui que le lot attend.
 */
final class PendingTriggersOutrankAnEngineStepTest extends KernelTestCase
{
    /**
     * **Le bord qui rougissait** : une tâche de tour est Outstanding **et** un lot attend son ordre,
     * donc le moteur doit se taire.
     */
    public function test_a_batch_awaiting_its_order_silences_the_engine_step(): void
    {
        $board = $this->boardWithAnOutstandingTask();

        self::assertNotNull(
            $this->engine()->outstanding($board),
            'le montage doit bien porter une tâche de tour, sinon le test ne mesure rien',
        );

        $board->setPendingTriggers($this->batchOfTwo(seat: 0));

        self::assertFalse(
            $this->steps()->engineStepIsOutstanding($board),
            'rule 383.3.d : le lot est la question d’un siège, pas un pas du moteur',
        );
    }

    /**
     * **L'autre bord, et il compte autant** : sans lui, un `false` inconditionnel passerait le test
     * ci-dessus et **gèlerait toutes les parties**. La même tâche, sans lot, reste un pas du moteur.
     */
    public function test_the_same_task_without_a_batch_stays_an_engine_step(): void
    {
        $board = $this->boardWithAnOutstandingTask();

        self::assertTrue(
            $this->steps()->engineStepIsOutstanding($board),
            'aucun lot n’attend : la tâche de tour a le sol',
        );
    }

    /**
     * **Et le SIÈGE attendu est bien celui du lot** — c'est ce qui rend le `false` ci-dessus sûr :
     * `advance()` retombe sur sa branche de sièges, qui dispatche `orderTriggers()`.
     *
     * Un `false` renvoyé vers un `awaitedSeat()` qui répondrait `null` aurait remplacé un plantage
     * par un gel silencieux, c'est-à-dire par le défaut que
     * `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel` demande de ne jamais accepter.
     */
    public function test_the_seat_the_batch_awaits_is_the_one_the_engine_hands_over_to(): void
    {
        $board = $this->boardWithAnOutstandingTask();
        $board->setPendingTriggers($this->batchOfTwo(seat: 1));

        self::assertSame(1, $board->pendingTriggers()->awaitedSeat());
        self::assertSame(1, $this->engine()->awaitedSeat($board), 'rule 383.3.d');
    }

    /**
     * **383.3.d — un lot de PLUSIEURS, parce qu'un lot d'un seul ne pose aucune question.**
     *
     * Les deux déclenchements sont du même siège et portent le même événement : c'est la forme
     * exacte des 55 lots que les parties mesurées produisent — deux écoutantes de `card_played`
     * chez le même joueur. L'événement est écrit ici en dur et n'est jamais relu : ce que ce test
     * mesure est l'ARBITRAGE entre un lot et un pas du moteur, jamais ce qui a rempli le lot.
     */
    private function batchOfTwo(int $seat): PendingTriggers
    {
        return new PendingTriggers([
            new PendingTrigger('p' . $seat . ':unit:0', $seat, 0, AbilitySection::RulesText, 'card_played'),
            new PendingTrigger('p' . $seat . ':unit:1', $seat, 0, AbilitySection::RulesText, 'card_played'),
        ]);
    }

    /** Un plateau dont la 117 est faite : le tour commence, donc une tâche est Outstanding. */
    private function boardWithAnOutstandingTask(): Boardgame
    {
        $board = Boardgame::newDuel('m-order', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function steps(): RiftboundAdvanceSession
    {
        $steps = static::getContainer()->get(RiftboundAdvanceSession::class);
        \assert($steps instanceof RiftboundAdvanceSession);

        return $steps;
    }

    private function engine(): RiftboundTurnEngine
    {
        $engine = static::getContainer()->get(RiftboundTurnEngine::class);
        \assert($engine instanceof RiftboundTurnEngine);

        return $engine;
    }
}
