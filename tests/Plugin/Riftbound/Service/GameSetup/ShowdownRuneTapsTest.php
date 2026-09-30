<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\OfferedShowdownAction;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownActionKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\TestCase;

/**
 * **164.2 / 429.3 — le siège qui a le Focus tape ses runes AVANT d'annoncer sa carte**
 * (`RiftboundTurnActions` `#les-taps-du-showdown`, task-178 entrée 2).
 *
 * La session 303 refusait `add:exhaust:…` au rang 123 : « *is not a legal action during a
 * Showdown* ». Ces tests tiennent le contrat de l'offre — les taps sont là, à leur place, sous la
 * 347.1 — et celui qui garde le CPU inchangé : un tap n'est pas une réponse (429.2.a), donc ni le
 * Smart Pass, ni `only_legal_action`, ni `first_showdown_play` ne le comptent.
 */
final class ShowdownRuneTapsTest extends TestCase
{
    /**
     * L'offre : la passe, puis les `[Add]` du plateau, puis la main — l'ordre de la Main Phase.
     */
    public function test_the_showdown_offers_the_add_abilities_of_the_board_before_the_hand(): void
    {
        $actions = (new RiftboundTurnActions())->forShowdown([], [], $this->base());

        self::assertSame(
            ['showdown:pass_focus', 'add:exhaust:p0:rune:0', 'add:ready:p0:rune:1', 'add:recycle:p0:rune:0'],
            array_column($actions, 'id'),
        );
        self::assertSame('347.1', $actions[1]['rule'], 'rule 347.1 — 164.2.a est [Reaction], donc legally timed');
        self::assertSame('429.2', $actions[2]['rule'], 'une annulation garde le numéro de ce qu\'elle défait');
        self::assertSame('347.1', $actions[3]['rule'], 'rule 347.1 — 164.2.b est [Reaction] aussi');
        self::assertSame(AwaitingKind::Showdown->value, $actions[1]['type']);
    }

    /**
     * L'appartenance : ce que la 303 refusait passe, et un tap hors de l'offre reste refusé.
     */
    public function test_a_tap_is_legal_during_a_showdown_and_an_unoffered_one_is_not(): void
    {
        $actions = new RiftboundTurnActions();

        $actions->assertLegalInShowdown('add:exhaust:p0:rune:0', [], [], $this->base());

        $this->expectException(SessionActionRefusedException::class);
        $actions->assertLegalInShowdown('add:exhaust:p0:rune:9', [], [], $this->base());
    }

    /**
     * 429.2.a — le Focus ne passe pas sur un `[Add]`, donc une fenêtre qui n'offre que sa passe et
     * des taps n'a RIEN à répondre : c'est le compte du Smart Pass et d'`only_legal_action`.
     */
    public function test_a_tap_is_not_an_answer_to_the_window(): void
    {
        $offered = (new RiftboundTurnActions())->forShowdown([], [], $this->base());

        self::assertCount(4, $offered);
        self::assertSame(['showdown:pass_focus'], array_column(RiftboundTurnActions::answersIn($offered), 'id'));
    }

    /**
     * Une politique de Showdown ne tape jamais d'avance : `firstAnswer()` saute le genre `Add`.
     */
    public function test_the_first_answer_of_a_view_is_never_a_tap(): void
    {
        $view = new ShowdownView(0, [
            new OfferedShowdownAction('showdown:pass_focus', ShowdownActionKind::Pass, '347.2'),
            new OfferedShowdownAction('add:exhaust:p0:rune:0', ShowdownActionKind::Add, '347.1'),
            new OfferedShowdownAction('play:p0:gust:1', ShowdownActionKind::Play, '347.1'),
        ], 0, 0, 1);

        self::assertSame('play:p0:gust:1', $view->firstAnswer());

        $onlyTaps = new ShowdownView(0, [
            new OfferedShowdownAction('showdown:pass_focus', ShowdownActionKind::Pass, '347.2'),
            new OfferedShowdownAction('add:exhaust:p0:rune:0', ShowdownActionKind::Add, '347.1'),
        ], 0, 0, 1);

        self::assertNull($onlyTaps->firstAnswer(), 'rule 347.2 — rien à jouer, la politique rend le Focus');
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
