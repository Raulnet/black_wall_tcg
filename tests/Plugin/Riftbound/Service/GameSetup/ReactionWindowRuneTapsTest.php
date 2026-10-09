<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\TestCase;

/**
 * **164.2 / 430.3 — le siège qui a la Priority tape ses runes dans la fenêtre de Reactions (338.1)**
 * (`RiftboundTurnActions` `#les-taps-du-showdown`, task-178 entrée 4).
 *
 * L'entrée 2 a ouvert les taps au Showdown et nommé la seconde fenêtre qui les refusait : « taper
 * puis jouer une Reaction » était refusé en réponse à un sort, « jouer puis payer sous l'attente
 * `pay` » passait. Ces tests tiennent le même contrat que `ShowdownRuneTapsTest`, sous la 338.1.a :
 * l'offre porte les taps à leur place, et un tap n'est pas une réponse (430.2.a).
 */
final class ReactionWindowRuneTapsTest extends TestCase
{
    /** L'offre : la passe, puis les `[Add]` du plateau, puis la main — l'ordre du Showdown. */
    public function test_the_reaction_window_offers_the_add_abilities_of_the_board_before_the_hand(): void
    {
        $actions = (new RiftboundTurnActions())->forReactionWindow([], [], $this->base());

        self::assertSame(
            ['chain:pass_priority', 'add:exhaust:p0:rune:0', 'add:ready:p0:rune:1', 'add:recycle:p0:rune:0'],
            array_column($actions, 'id'),
        );
        self::assertSame('338.1.a', $actions[1]['rule'], 'rule 338.1.a — 164.2.a est [Reaction], donc legally timed');
        self::assertSame('429.2', $actions[2]['rule'], 'une annulation garde le numéro de ce qu\'elle défait');
        self::assertSame('338.1.a', $actions[3]['rule'], 'rule 338.1.a — 164.2.b est [Reaction] aussi');
        self::assertSame(AwaitingKind::Reaction->value, $actions[1]['type']);
    }

    /** L'appartenance : un tap offert passe, un tap hors de l'offre reste refusé sous la 338.1. */
    public function test_a_tap_is_legal_in_the_reaction_window_and_an_unoffered_one_is_not(): void
    {
        $actions = new RiftboundTurnActions();

        $actions->assertLegalInReactionWindow('add:exhaust:p0:rune:0', [], [], $this->base());

        $this->expectException(SessionActionRefusedException::class);
        $actions->assertLegalInReactionWindow('add:exhaust:p0:rune:9', [], [], $this->base());
    }

    /** 430.2.a — la Priority ne passe pas sur un `[Add]` : la passe seule reste la seule réponse. */
    public function test_a_tap_is_not_an_answer_to_the_window(): void
    {
        $offered = (new RiftboundTurnActions())->forReactionWindow([], [], $this->base());

        self::assertCount(4, $offered);
        self::assertSame(['chain:pass_priority'], array_column(RiftboundTurnActions::answersIn($offered), 'id'));
    }

    /**
     * @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(): array
    {
        $ready = ['instanceId' => 'p0:rune:0', 'cardId' => 'rune', 'exhausted' => false, 'undoable' => false];
        $spent = ['instanceId' => 'p0:rune:1', 'cardId' => 'rune', 'exhausted' => true, 'undoable' => true];

        return ['runes' => [$ready], 'floating' => [], 'adds' => [$ready, $spent]];
    }
}
