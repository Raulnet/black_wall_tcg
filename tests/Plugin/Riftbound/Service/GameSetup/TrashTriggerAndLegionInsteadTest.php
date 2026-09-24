<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-158, T2** — une déclenchée qui écoute DEPUIS LE TRASH et dont le coût est un « *you may
 * discard 1* » (`Super Mega Death Rocket!`, 385.2 / 383.3.a / 383.3.b), et « *[Legion] — Kill it now
 * instead* » sur un sort dont l'instruction remplacée est une retardée (`Noxian Guillotine`,
 * 812.1.b.1 / 390.2).
 */
final class TrashTriggerAndLegionInsteadTest extends KernelTestCase
{
    private const ROCKET = 'ogn-252-298';

    private const GUILLOTINE = 'ogn-254-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    public function test_the_rocket_returns_from_the_trash_when_its_controller_conquers_and_discards(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:rocket', self::ROCKET, 0, 0, ZoneId::Trash));
        $board->player(0)->hand->add(new CardInstance('p0:fodder', self::VANILLA, 0, 0, ZoneId::Hand));

        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, null));
        $this->detector()->detect($board);
        self::assertCount(1, $board->chain()->items(), 'rule 385.2 : elle écoute depuis le Trash');

        // 383.3.a — le oui/non d'abord, sans prix ; 383.3.b — la défausse ensuite.
        self::assertSame('chain:await_optional_cost', $this->action()->pendingAbility($board)?->actionId);
        $this->action()->payOptionalBaseCost($board, 0, new ActivationCosts(new CardCost(0, 0)));
        self::assertSame('chain:await_base_cost', $this->action()->pendingAbility($board)?->actionId);
        self::assertSame(SuspensionStage::BaseCost, $board->suspendedResolution()?->stage);
        $choice = array_column($this->action()->pendingChoices($board), 'id')[0];
        $this->action()->chooseDiscard($board, 0, $choice);
        self::assertSame('chain:finalize_ability', $this->action()->pendingAbility($board)?->actionId);
        $this->action()->resolve($board);

        self::assertNotNull($board->player(0)->trash->find('p0:fodder'), 'rule 422 : « discard 1 »');
        self::assertNotNull($board->player(0)->hand->find('p0:rocket'), 'rule 385.2 : « return this from your trash to your hand »');
    }

    public function test_the_rocket_can_be_declined_and_does_not_listen_from_the_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:rocket', self::ROCKET, 0, 0, ZoneId::Trash));
        $board->player(0)->hand->add(new CardInstance('p0:fodder', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, null));
        $this->detector()->detect($board);
        $this->action()->pendingAbility($board);
        $this->action()->declineOptionalBaseCost($board, 0);

        self::assertSame([], $board->chain()->items(), 'rule 383.3.a.2 : déclinée, elle n’a pas déclenché');
        self::assertNotNull($board->player(0)->trash->find('p0:rocket'));

        // 385.2 — « *and not anywhere else* » : en main, elle n'écoute pas.
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:rocket', self::ROCKET, 0, 0, ZoneId::Hand));
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, null));
        $this->detector()->detect($board);
        self::assertSame([], $board->chain()->items());
    }

    /** 390.2 — sans Legion : une retardée sur la cible, qui la tue la première fois qu'elle est blessée. */
    public function test_without_legion_the_guillotine_waits_for_the_next_damage(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::GUILLOTINE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:doomed', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:guillotine', self::GUILLOTINE, 0, 0, ZoneId::Hand));

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:doomed'], sourceInstanceId: 'p0:guillotine');
        self::assertNotNull($board->player(1)->base->find('p1:doomed'), 'rule 812.1.c : aucune autre carte jouée, pas de Kill immédiat');
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.2 : la retardée est inscrite');

        $this->executor()->dealSplit($board, ['p1:doomed' => 1], 0);
        $this->detector()->detect($board);
        $this->action()->resolve($board);

        self::assertNotNull($board->player(1)->trash->find('p1:doomed'), 'rule 428 : « Kill it the next time it takes damage »');
    }

    /** 812.1.b.1 — avec Legion : « *Kill it now instead* », et rien n'est inscrit. */
    public function test_with_legion_the_guillotine_kills_now_instead(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::GUILLOTINE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:doomed', self::VANILLA, 1, 1, ZoneId::Base));
        // 812.1.c — une AUTRE carte finalisée par ce siège ce tour.
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:another'));

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:doomed'], sourceInstanceId: 'p0:guillotine');

        self::assertNotNull($board->player(1)->trash->find('p1:doomed'), 'rule 812.1.b.1 : « Kill it now instead »');
        self::assertSame([], $board->delayedAbilities(), 'rule 812.1.b.1 : la retardée est remplacée');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-158-t2', 'Alice', 'Bo', rngSeed: 158, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function detector(): RiftboundTriggerDetector
    {
        $service = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($service instanceof RiftboundTriggerDetector);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::ROCKET) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
